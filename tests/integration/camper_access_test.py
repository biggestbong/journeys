"""Exercise Camper and legacy Diary endpoints on a disposable Nextcloud instance."""

import base64
import json
import os
import urllib.error
import urllib.request

BASE = os.environ["BASE_URL"].rstrip("/") + "/index.php/apps/journeys"
OWNER = (os.environ["OWNER_USER"], os.environ["OWNER_PW"])
MEMBER = (os.environ["MEMBER_USER"], os.environ["MEMBER_PW"])
TRIPS = "/camper/trips"
DIARY = "/diary/journals"


def request(method, path, user=OWNER, data=None, status=200, image=False):
    headers = {"OCS-APIRequest": "true"} if not path.startswith("/s/") else {}
    if user is not None:
        token = base64.b64encode(":".join(user).encode()).decode()
        headers["Authorization"] = f"Basic {token}"
    body = None
    if data is not None:
        headers["Content-Type"] = "application/json"
        body = json.dumps(data).encode()
    call = urllib.request.Request(BASE + path, headers=headers, data=body, method=method)
    try:
        response = urllib.request.urlopen(call, timeout=20)
    except urllib.error.HTTPError as error:
        response = error
    with response:
        payload = response.read()
        assert response.status == status, (method, path, status, response.status, payload[:500])
        print(f"{response.status} {method} {path if not path.startswith('/s/') else '/s/{token}'}")
        if path.startswith("/s/") and status == 200:
            assert "no-store" in response.headers.get("Cache-Control", "")
        if image:
            assert response.headers.get_content_type() == "image/png"
            return payload
        return json.loads(payload) if user is not None else payload.decode()


def public_entry(page, date):
    entries = page.split('<li class="jd-entry">')[1:]
    matching = [entry for entry in entries if f'<time class="jd-date">{date}</time>' in entry]
    assert len(matching) == 1, date
    return matching[0]


def test_camper():
    created = []
    trip_data = {"title": "Camper access test", "description": "Test trip",
                 "startDate": "2026-11-20", "endDate": "2026-11-25"}
    route_data = {"date": "2026-11-22", "points": [
        {"label": "Start", "lat": 0, "lon": 0},
        {"label": "Stop", "lat": 40, "lon": -3},
        {"label": "Destination", "lat": 41, "lon": -4},
    ]}
    try:
        request("POST", TRIPS, data={**trip_data, "endDate": "2026-11-01"}, status=400)
        trip = request("POST", TRIPS, data=trip_data, status=201)["trip"]
        trip_id = trip["id"]
        created.append(trip_id)
        url = f"{TRIPS}/{trip_id}"
        legacy_url = f"{DIARY}/{trip_id}"
        other_id = request("POST", DIARY, user=MEMBER, data={"title": "Other journal"}, status=201)["journal"]["id"]
        other = f"{TRIPS}/{other_id}"
        created.append(other_id)

        assert (trip["startDate"], trip["endDate"]) == ("2026-11-20", "2026-11-25")
        assert trip["entries"] == []
        assert not any(t["id"] == trip_id for t in request("GET", TRIPS, MEMBER)["trips"])
        request("GET", url, MEMBER, status=404)
        request("GET", legacy_url, MEMBER, status=404)
        request("GET", legacy_url, user=None, status=401)
        request("PUT", url, MEMBER, data=trip_data, status=404)
        request("POST", url + "/routes", MEMBER, data=route_data, status=404)
        request("POST", legacy_url + "/members", data={"type": "user", "principal": MEMBER[0]})
        assert any(t["id"] == trip_id for t in request("GET", TRIPS, MEMBER)["trips"])
        updated = request("PUT", url, MEMBER, {**trip_data, "description": "Co-edited", "endDate": "2026-11-26"})["trip"]
        assert (updated["description"], updated["endDate"]) == ("Co-edited", "2026-11-26")

        first = request("POST", url + "/entries", MEMBER, {"date": "2026-11-22"}, status=201)["entry"]["id"]
        second = request("POST", url + "/entries", data={"date": "2026-11-23"}, status=201)["entry"]["id"]
        foreign = request("POST", other + "/entries", MEMBER, {"date": "2026-11-22"}, status=201)["entry"]["id"]
        diary = request("GET", legacy_url)["journal"]
        assert (diary["startDate"], diary["endDate"]) == ("2026-11-22", "2026-11-23")
        assert request("GET", url)["trip"]["startDate"] == "2026-11-20"
        assert [entry["id"] for entry in diary["entries"]] == [first, second]

        routes = url + "/routes"
        request("POST", routes, data={**route_data, "points": route_data["points"][:1]}, status=400)
        route = request("POST", routes, MEMBER, route_data, status=201)["route"]
        assert [p["sortOrder"] for p in route["points"]] == [0, 1, 2]
        request("POST", routes, data=route_data, status=409)
        request("DELETE", f"{other}/routes/{route['id']}", MEMBER, status=404)
        route_url = f"{routes}/{route['id']}"
        moved = request("PUT", route_url, data={**route_data, "date": "2026-11-23", "points": route_data["points"][::-1]})["route"]
        assert moved["routeDate"] == "2026-11-23"
        reloaded = request("GET", url)["trip"]["routes"][0]
        assert reloaded["routeDate"] == "2026-11-23"
        assert [p["label"] for p in reloaded["points"]] == ["Destination", "Stop", "Start"]

        campsites = url + "/campsites"
        place = {"entryId": first, "name": "Waterfront <Test>", "lat": 0, "lon": 0,
                 "nightlyPrice": "0,000", "currency": "eur", "amenities": "Drinking water"}
        request("POST", campsites, MEMBER, {**place, "entryId": foreign}, status=404)
        request("POST", campsites, data={**place, "lat": 95}, status=400)
        campsite = request("POST", campsites, MEMBER, place, status=201)["campsite"]
        assert (campsite["nightlyPrice"], campsite["currency"]) == ("0.000", "EUR")
        second_campsite = request("POST", campsites, data={
            **place, "name": "Second campsite for the day", "lat": 0.001, "nightlyPrice": None, "currency": None,
        }, status=201)["campsite"]
        entries = request("GET", legacy_url, MEMBER)["journal"]["entries"]
        assert [p["id"] for p in entries[0]["campsites"]] == [campsite["id"], second_campsite["id"]]
        assert entries[1]["campsites"] == []
        request("POST", other + "/campsites", MEMBER, {**place, "entryId": foreign, "name": "Foreign campsite"}, status=201)
        token = request("POST", legacy_url + "/share")["token"]
        public_url = f"/s/{token}"
        public = request("GET", public_url, user=None)
        first_day = public_entry(public, "2026-11-22")
        assert "Waterfront &lt;Test&gt;" in first_day
        assert "Waterfront <Test>" not in public
        assert "0, 0" in first_day and "0 EUR" in first_day and "Drinking water" in first_day
        assert "Second campsite for the day" in first_day
        assert 'class="jd-campsites"' not in public_entry(public, "2026-11-23")
        assert "Foreign campsite" not in public
        assert 'class="jd-map-legend"' in public
        if os.getenv("VERIFY_MAP_PNG"):
            png = request("GET", public_url + "/map", user=None, image=True)
            assert png.startswith(b"\x89PNG\r\n\x1a\n")
        request("DELETE", f"{campsites}/{second_campsite['id']}")
        request("PUT", f"{other}/campsites/{campsite['id']}", MEMBER, {**place, "entryId": foreign}, status=404)
        revised = request("PUT", f"{campsites}/{campsite['id']}", data={**place, "entryId": second, "name": "New waterfront"})["campsite"]
        assert revised["entryId"] == second
        reloaded = request("GET", url)["trip"]["campsites"][0]
        assert (reloaded["id"], reloaded["entryId"], reloaded["name"]) == (campsite["id"], second, "New waterfront")
        public = request("GET", public_url, user=None)
        assert 'class="jd-campsites"' not in public_entry(public, "2026-11-22")
        assert "New waterfront" in public_entry(public, "2026-11-23")
        request("DELETE", f"{campsites}/{campsite['id']}", MEMBER)
        request("DELETE", f"{campsites}/{campsite['id']}", status=404)
        request("POST", campsites, data={**place, "entryId": second}, status=201)
        request("DELETE", f"/diary/entries/{second}")
        details = request("GET", url)["trip"]
        assert details["campsites"] == [] and len(details["routes"]) == 1
        assert 'class="jd-campsites"' not in request("GET", public_url, user=None)
        request("POST", legacy_url + "/unshare")
        request("GET", public_url, user=None, status=404)
        request("GET", public_url + "/map", user=None, status=404)
        request("DELETE", route_url, MEMBER)
        assert request("GET", url)["trip"]["routes"] == []

        request("DELETE", legacy_url + f"/members/user/{MEMBER[0]}")
        request("GET", url, MEMBER, status=404)
    finally:
        for trip_id in created:
            user = OWNER if trip_id == created[0] else MEMBER
            request("DELETE", f"{DIARY}/{trip_id}", user)


if __name__ == "__main__":
    test_camper()
    print("Camper API, permissions and legacy diary checks passed.")
