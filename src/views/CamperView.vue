<template>
	<main class="camper">
		<header class="camper-header">
			<div>
				<NcButton v-if="trip" :disabled="busy" @click="back">{{ t('journeys', 'All trips') }}</NcButton>
				<h1>{{ trip ? trip.title : t('journeys', 'Camper diary') }}</h1>
				<p v-if="trip && dateRange(trip)" class="camper-muted">{{ dateRange(trip) }}</p>
			</div>
			<NcButton v-if="!editor" type="primary" :disabled="busy" @click="editTrip">
				{{ trip ? t('journeys', 'Edit trip') : t('journeys', 'New trip') }}
			</NcButton>
		</header>

		<p v-if="error" class="camper-error" role="alert">{{ error }}</p>
		<p v-if="status" role="status">{{ status }}</p>
		<p v-if="busy" role="status">{{ t('journeys', 'Working…') }}</p>

		<form v-if="editor === 'trip'" class="camper-panel" @submit.prevent="saveTrip">
			<h2>{{ trip ? t('journeys', 'Edit trip') : t('journeys', 'New trip') }}</h2>
			<fieldset :disabled="busy">
				<label>{{ t('journeys', 'Title') }}<input v-model="form.title" maxlength="255" required></label>
				<div class="camper-grid">
					<label>{{ t('journeys', 'Start date') }}<input v-model="form.startDate" type="date" min="1000-01-01" max="9999-12-31"></label>
					<label>{{ t('journeys', 'End date') }}<input v-model="form.endDate" type="date" min="1000-01-01" max="9999-12-31"></label>
				</div>
				<label>{{ t('journeys', 'Description') }}<textarea v-model="form.description" maxlength="10000" rows="4" /></label>
				<div class="camper-actions">
					<NcButton type="primary" native-type="submit" :disabled="busy">{{ t('journeys', 'Save') }}</NcButton>
					<NcButton :disabled="busy" @click="cancel">{{ t('journeys', 'Cancel') }}</NcButton>
				</div>
			</fieldset>
		</form>

		<template v-if="!trip">
			<ul v-if="trips.length" class="camper-items">
				<li v-for="item in trips" :key="item.id" class="camper-panel camper-row">
					<div>
						<h2>{{ item.title }}</h2>
						<p v-if="dateRange(item)" class="camper-muted">{{ dateRange(item) }}</p>
					</div>
					<NcButton :disabled="busy || !!editor" :aria-label="t('journeys', 'Open {title}', { title: item.title })" @click="openTrip(item.id)">
						{{ t('journeys', 'Open') }}
					</NcButton>
				</li>
			</ul>
			<p v-else-if="loaded && !editor && !busy">{{ t('journeys', 'Create your first trip to add daily routes and campsites.') }}</p>
			<NcButton v-else-if="!loaded && !busy && !editor" @click="loadTrips">{{ t('journeys', 'Retry') }}</NcButton>
		</template>

		<template v-else>
			<p v-if="trip.description && editor !== 'trip'" class="camper-description">{{ trip.description }}</p>

			<section class="camper-section" aria-labelledby="camper-routes">
				<div class="camper-row">
					<h2 id="camper-routes">{{ t('journeys', 'Daily routes') }}</h2>
					<NcButton :disabled="busy || !!editor" @click="editRoute()">{{ t('journeys', 'Add daily route') }}</NcButton>
				</div>
				<form v-if="editor === 'route'" class="camper-panel" @submit.prevent="saveRoute">
					<h3>{{ form.id ? t('journeys', 'Edit daily route') : t('journeys', 'Add daily route') }}</h3>
					<fieldset :disabled="busy">
						<label>{{ t('journeys', 'Date') }}<input v-model="form.date" type="date" min="1000-01-01" max="9999-12-31" required></label>
						<fieldset v-for="(point, index) in form.points" :key="point.key" class="camper-point">
							<legend>{{ pointRole(index, form.points.length) }}</legend>
							<label>{{ t('journeys', 'Place name') }}<input v-model="point.label" maxlength="255"></label>
							<div class="camper-grid">
								<label>{{ t('journeys', 'Latitude') }}<input v-model.trim="point.lat" inputmode="decimal" required></label>
								<label>{{ t('journeys', 'Longitude') }}<input v-model.trim="point.lon" inputmode="decimal" required></label>
							</div>
							<div v-if="index > 0 && index < form.points.length - 1" class="camper-actions">
								<NcButton :disabled="busy || index === 1" @click="moveStop(index, -1)">{{ t('journeys', 'Move up') }}</NcButton>
								<NcButton :disabled="busy || index === form.points.length - 2" @click="moveStop(index, 1)">{{ t('journeys', 'Move down') }}</NcButton>
								<NcButton :disabled="busy" @click="form.points.splice(index, 1)">{{ t('journeys', 'Remove stop') }}</NcButton>
							</div>
						</fieldset>
						<div class="camper-actions">
							<NcButton :disabled="busy || form.points.length >= 100" @click="addStop">{{ t('journeys', 'Add stop') }}</NcButton>
							<NcButton type="primary" native-type="submit" :disabled="busy">{{ t('journeys', 'Save') }}</NcButton>
							<NcButton :disabled="busy" @click="cancel">{{ t('journeys', 'Cancel') }}</NcButton>
						</div>
					</fieldset>
				</form>
				<p v-if="!trip.routes.length && editor !== 'route'" class="camper-muted">{{ t('journeys', 'No daily routes yet.') }}</p>
				<ul class="camper-items">
					<li v-for="route in trip.routes" :key="route.id" class="camper-panel">
						<div class="camper-row">
							<h3>{{ route.routeDate }}</h3>
							<div class="camper-actions">
								<NcButton :disabled="busy || !!editor" @click="editRoute(route)">{{ t('journeys', 'Edit') }}</NcButton>
								<NcButton :disabled="busy || !!editor" @click="removeRoute(route)">{{ t('journeys', 'Delete') }}</NcButton>
							</div>
						</div>
						<ol class="camper-route-points">
							<li v-for="(point, index) in route.points" :key="point.id">
								<strong>{{ pointRole(index, route.points.length) }}</strong>
								{{ point.label ? ' · ' + point.label : '' }} <span class="camper-muted">({{ point.lat }}, {{ point.lon }})</span>
							</li>
						</ol>
					</li>
				</ul>
			</section>

			<section class="camper-section" aria-labelledby="camper-campsites">
				<div class="camper-row">
					<h2 id="camper-campsites">{{ t('journeys', 'Campsites') }}</h2>
					<div class="camper-actions">
						<NcButton :disabled="busy || !!editor" @click="editEntry">{{ t('journeys', 'Add diary day') }}</NcButton>
						<NcButton :disabled="busy || !!editor || !trip.entries.length" @click="editCampsite()">{{ t('journeys', 'Add campsite') }}</NcButton>
					</div>
				</div>
				<p v-if="!trip.entries.length && editor !== 'entry'" class="camper-muted">{{ t('journeys', 'Add a diary day to record a campsite.') }}</p>
				<p v-else-if="trip.entries.length && !trip.campsites.length && editor !== 'campsite'" class="camper-muted">{{ t('journeys', 'No campsites yet.') }}</p>
				<form v-if="editor === 'entry'" class="camper-panel" @submit.prevent="saveEntry">
					<h3>{{ t('journeys', 'Add diary day') }}</h3>
					<fieldset :disabled="busy">
						<label>{{ t('journeys', 'Date') }}<input v-model="form.date" type="date" min="1000-01-01" max="9999-12-31" required></label>
						<div class="camper-actions">
							<NcButton type="primary" native-type="submit" :disabled="busy">{{ t('journeys', 'Save') }}</NcButton>
							<NcButton :disabled="busy" @click="cancel">{{ t('journeys', 'Cancel') }}</NcButton>
						</div>
					</fieldset>
				</form>
				<div v-if="editor === 'campsite'" class="camper-panel">
					<h3>{{ form.campsite ? t('journeys', 'Edit campsite') : t('journeys', 'Add campsite') }}</h3>
					<CampsiteEditor :campsite="form.campsite"
						:entry-id="form.entryId"
						:entries="trip.entries"
						:busy="busy"
						@save="saveCampsite"
						@cancel="cancel" />
				</div>
				<ul class="camper-items">
					<li v-for="place in trip.campsites" :key="place.id" class="camper-panel">
						<div class="camper-row">
							<h3>{{ place.name }}</h3>
							<div class="camper-actions">
								<NcButton :disabled="busy || !!editor" @click="editCampsite(place)">{{ t('journeys', 'Edit') }}</NcButton>
								<NcButton :disabled="busy || !!editor" @click="removeCampsite(place)">{{ t('journeys', 'Delete') }}</NcButton>
							</div>
						</div>
						<p class="camper-muted">{{ entryLabel(entriesById[place.entryId]) }} · {{ place.lat }}, {{ place.lon }}</p>
						<p v-if="place.nightlyPrice !== null">{{ t('journeys', 'Price per night') }} · {{ place.nightlyPrice }} {{ place.currency }}</p>
						<p v-if="place.amenities" class="camper-description">{{ place.amenities }}</p>
					</li>
				</ul>
			</section>
		</template>
	</main>
</template>

<script>
import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'
import NcButton from '@nextcloud/vue/dist/Components/NcButton.js'
import CampsiteEditor from '../components/CampsiteEditor.vue'

const API = generateUrl('/apps/journeys/camper/trips')

export default {
	name: 'CamperView',
	components: { NcButton, CampsiteEditor },
	data() {
		return {
			trips: [],
			trip: null,
			editor: null,
			form: null,
			busy: false,
			loaded: false,
			error: '',
			status: '',
			pointKey: 0,
		}
	},
	computed: {
		entriesById() {
			return Object.fromEntries(this.trip.entries.map(entry => [entry.id, entry]))
		},
	},
	mounted() {
		this.loadTrips()
	},
	methods: {
		async run(action) {
			if (this.busy) return
			this.busy = true
			this.error = ''
			this.status = ''
			try {
				await action()
			} catch (error) {
				const message = error.response?.data?.error
				this.error = typeof message === 'string' && [400, 401, 404, 409].includes(error.response.status)
					? this.t('journeys', message)
					: this.t('journeys', 'The request failed. Please try again.')
			} finally {
				this.busy = false
			}
		},
		loadTrips() {
			return this.run(async () => {
				const { data } = await axios.get(API)
				this.trips = data.trips
				this.loaded = true
			})
		},
		openTrip(id) {
			return this.run(async () => {
				const { data } = await axios.get(API + '/' + id)
				this.trip = data.trip
			})
		},
		back() {
			this.trip = null
			this.cancel()
			this.loadTrips()
		},
		startEditor(name, form) {
			this.error = ''
			this.status = ''
			this.editor = name
			this.form = form
		},
		cancel() {
			this.editor = null
			this.form = null
			this.error = ''
		},
		saved() {
			this.cancel()
			this.status = this.t('journeys', 'Saved.')
		},
		editTrip() {
			const trip = this.trip
			this.startEditor('trip', {
				title: trip?.title ?? '',
				description: trip?.description ?? '',
				startDate: trip?.startDate ?? '',
				endDate: trip?.endDate ?? '',
			})
		},
		saveTrip() {
			return this.run(async () => {
				const { data } = this.trip
					? await axios.put(API + '/' + this.trip.id, this.form)
					: await axios.post(API, this.form)
				this.trip = data.trip
				this.saved()
			})
		},
		dateRange(trip) {
			if (!trip.startDate && !trip.endDate) return ''
			if (!trip.endDate || trip.startDate === trip.endDate) return trip.startDate
			if (!trip.startDate) return this.t('journeys', 'Until {date}', { date: trip.endDate })
			return trip.startDate + ' – ' + trip.endDate
		},
		entryLabel(entry) {
			if (!entry) return ''
			return entry.title ? entry.date + ' · ' + entry.title : entry.date
		},
		pointRole(index, length) {
			if (index === 0) return this.t('journeys', 'Start')
			if (index === length - 1) return this.t('journeys', 'Destination')
			return this.t('journeys', 'Stop {number}', { number: index })
		},
		pointForm(point) {
			return { key: this.pointKey++, label: point?.label ?? '', lat: point?.lat ?? '', lon: point?.lon ?? '' }
		},
		editRoute(route) {
			this.startEditor('route', {
				id: route?.id,
				date: route?.routeDate ?? this.trip.startDate ?? '',
				points: route ? route.points.map(point => this.pointForm(point)) : [this.pointForm(), this.pointForm()],
			})
		},
		addStop() {
			this.form.points.splice(this.form.points.length - 1, 0, this.pointForm())
		},
		moveStop(index, direction) {
			const [point] = this.form.points.splice(index, 1)
			this.form.points.splice(index + direction, 0, point)
		},
		saveRoute() {
			const { id, date, points } = this.form
			const payload = { date, points: points.map(({ lat, lon, label }) => ({ lat, lon, label })) }
			return this.saveItem('routes', 'route', id, payload, (a, b) => a.routeDate.localeCompare(b.routeDate))
		},
		removeRoute(route) {
			return this.removeItem('routes', route.id, this.t('journeys', 'Delete this daily route?'))
		},
		editEntry() {
			this.startEditor('entry', { date: this.trip.startDate ?? '' })
		},
		saveEntry() {
			return this.run(async () => {
				const { data } = await axios.post(API + '/' + this.trip.id + '/entries', this.form)
				this.trip.entries.push(data.entry)
				this.trip.entries.sort((a, b) => a.date.localeCompare(b.date))
				this.editCampsite(undefined, data.entry.id)
				this.status = this.t('journeys', 'Diary day saved.')
			})
		},
		editCampsite(place = null, entryId) {
			this.startEditor('campsite', {
				campsite: place,
				entryId: place?.entryId ?? entryId ?? this.trip.entries[0].id,
			})
		},
		saveCampsite(payload) {
			const id = this.form.campsite?.id
			return this.saveItem('campsites', 'campsite', id, payload, (a, b) => {
				const date = place => this.entriesById[place.entryId]?.date ?? ''
				return date(a).localeCompare(date(b)) || a.id - b.id
			})
		},
		removeCampsite(place) {
			return this.removeItem('campsites', place.id, this.t('journeys', 'Delete this campsite?'))
		},
		saveItem(collection, responseKey, id, payload, compare) {
			const url = API + '/' + this.trip.id + '/' + collection
			return this.run(async () => {
				const { data } = id ? await axios.put(url + '/' + id, payload) : await axios.post(url, payload)
				this.trip[collection] = [...this.trip[collection].filter(item => item.id !== id), data[responseKey]].sort(compare)
				this.saved()
			})
		},
		removeItem(collection, id, message) {
			if (!window.confirm(message)) return
			return this.run(async () => {
				await axios.delete(API + '/' + this.trip.id + '/' + collection + '/' + id)
				this.trip[collection] = this.trip[collection].filter(item => item.id !== id)
				this.status = this.t('journeys', 'Deleted.')
			})
		},
	},
}
</script>

<style scoped>
.camper {
	box-sizing: border-box;
	max-width: 920px;
	margin: 0 auto;
	padding: clamp(14px, 3vw, 36px);
}
.camper-header, .camper-row {
	display: flex;
	align-items: center;
	justify-content: space-between;
	flex-wrap: wrap;
	gap: 12px;
}
.camper h1, .camper h2, .camper h3 {
	margin: 0;
	overflow-wrap: anywhere;
}
.camper-header h1 {
	margin-top: 8px;
	font-size: 1.8em;
}
.camper-description {
	margin-top: 8px;
	white-space: pre-wrap;
	overflow-wrap: anywhere;
}
.camper-muted {
	color: var(--color-text-maxcontrast);
}
.camper-error {
	color: var(--color-error-text, var(--color-error));
	padding-block: 8px;
}
.camper-section {
	margin-top: 28px;
}
.camper-items {
	padding: 0;
	list-style: none;
}
.camper-panel {
	margin-block: 12px;
	padding: 16px;
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius-large);
	overflow-wrap: anywhere;
}
.camper-actions, .camper-grid {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
}
.camper-grid > label {
	flex: 1 1 180px;
	min-width: 0;
}
.camper form fieldset {
	margin: 0;
	padding: 0;
	border: 0;
	min-width: 0;
}
.camper form > fieldset {
	margin-top: 8px;
}
.camper form label {
	display: block;
	margin-bottom: 12px;
}
.camper form :is(input, textarea, select) {
	box-sizing: border-box;
	display: block;
	width: 100%;
	margin-top: 4px;
}
.camper form .camper-point {
	margin-bottom: 12px;
	padding: 8px 12px;
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius);
}
.camper-point legend {
	padding-inline: 4px;
	font-weight: bold;
}
.camper-route-points {
	padding-inline-start: 22px;
}
</style>
