<template>
	<section class="entry-campsites">
		<div class="entry-campsites__row">
			<h3>{{ t('journeys', 'Campsites') }}</h3>
			<NcButton :disabled="busy || editing" @click="openEditor()">{{ t('journeys', 'Add campsite') }}</NcButton>
		</div>
		<p v-if="error" role="alert" class="entry-campsites__error">{{ error }}</p>
		<p v-if="status" role="status">{{ status }}</p>
		<ul v-if="campsites.length" class="entry-campsites__list">
			<li v-for="place in campsites" :key="place.id">
				<div class="entry-campsites__row">
					<strong>{{ place.name }}</strong>
					<div class="entry-campsites__actions">
						<NcButton :disabled="busy || editing" @click="openEditor(place)">{{ t('journeys', 'Edit') }}</NcButton>
						<NcButton :disabled="busy || editing" @click="remove(place)">{{ t('journeys', 'Delete') }}</NcButton>
					</div>
				</div>
				<p>{{ t('journeys', 'GPS coordinates') }} · {{ place.lat }}, {{ place.lon }}</p>
				<p v-if="place.nightlyPrice !== null">{{ t('journeys', 'Price per night') }} · {{ place.nightlyPrice }} {{ place.currency }}</p>
				<p v-if="place.amenities" class="entry-campsites__amenities">{{ place.amenities }}</p>
			</li>
		</ul>
		<CampsiteEditor v-if="editing"
			:campsite="selected"
			:entry-id="entryId"
			:busy="busy"
			@save="save"
			@cancel="closeEditor" />
	</section>
</template>

<script>
import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'
import NcButton from '@nextcloud/vue/dist/Components/NcButton.js'
import CampsiteEditor from './CampsiteEditor.vue'

export default {
	name: 'EntryCampsites',
	components: { NcButton, CampsiteEditor },
	props: {
		journalId: { type: Number, required: true },
		entryId: { type: Number, required: true },
		campsites: { type: Array, required: true },
	},
	data() {
		return { editing: false, selected: null, busy: false, error: '', status: '' }
	},
	computed: {
		url() {
			return generateUrl('/apps/journeys/camper/trips/{journalId}/campsites', { journalId: this.journalId })
		},
	},
	methods: {
		openEditor(place = null) {
			this.selected = place
			this.editing = true
			this.error = ''
			this.status = ''
		},
		closeEditor() {
			this.editing = false
			this.selected = null
			this.error = ''
		},
		save(payload) {
			const id = this.selected?.id
			return this.run(async () => {
				const { data } = id ? await axios.put(this.url + '/' + id, payload) : await axios.post(this.url, payload)
				const places = this.campsites.filter(place => place.id !== data.campsite.id)
				this.$emit('change', [...places, data.campsite].sort((a, b) => a.id - b.id))
				this.closeEditor()
				this.status = this.t('journeys', 'Saved.')
			})
		},
		remove(place) {
			if (!window.confirm(this.t('journeys', 'Delete this campsite?'))) return
			return this.run(async () => {
				await axios.delete(this.url + '/' + place.id)
				this.$emit('change', this.campsites.filter(item => item.id !== place.id))
				this.status = this.t('journeys', 'Deleted.')
			})
		},
		async run(action) {
			if (this.busy) return
			this.busy = true
			this.error = ''
			this.status = ''
			try {
				await action()
			} catch (error) {
				const message = error.response?.data?.error
				this.error = typeof message === 'string' && [400, 401, 404].includes(error.response.status)
					? this.t('journeys', message)
					: this.t('journeys', 'The request failed. Please try again.')
			} finally {
				this.busy = false
			}
		},
	},
}
</script>

<style scoped>
.entry-campsites { margin-top: 12px; }
.entry-campsites__row, .entry-campsites__actions {
	display: flex;
	align-items: center;
	flex-wrap: wrap;
	gap: 8px;
}
.entry-campsites__row { justify-content: space-between; }
.entry-campsites h3 { margin: 0; }
.entry-campsites__list { display: grid; gap: 8px; margin: 8px 0; padding: 0; list-style: none; }
.entry-campsites__list > li {
	padding: 8px 12px;
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius);
	overflow-wrap: anywhere;
}
.entry-campsites__amenities { white-space: pre-wrap; }
.entry-campsites__error { color: var(--color-error-text, var(--color-error)); }
</style>
