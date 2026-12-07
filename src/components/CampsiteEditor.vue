<template>
	<form class="campsite-editor" @submit.prevent="$emit('save', draft)">
		<fieldset :disabled="busy">
			<label v-if="entries.length">{{ t('journeys', 'Diary day') }}
				<select v-model="draft.entryId" required>
					<option v-for="entry in entries" :key="entry.id" :value="entry.id">{{ entry.date }}{{ entry.title ? ' · ' + entry.title : '' }}</option>
				</select>
			</label>
			<label>{{ t('journeys', 'Name') }}<input v-model="draft.name" maxlength="255" required></label>
			<div class="campsite-editor__grid">
				<label>{{ t('journeys', 'Latitude') }}<input v-model.trim="draft.lat" inputmode="decimal" required></label>
				<label>{{ t('journeys', 'Longitude') }}<input v-model.trim="draft.lon" inputmode="decimal" required></label>
				<label>{{ t('journeys', 'Price per night') }}<input v-model.trim="draft.nightlyPrice" inputmode="decimal"></label>
				<label>{{ t('journeys', 'Currency code') }}<input v-model.trim="draft.currency" placeholder="EUR" maxlength="3"></label>
			</div>
			<label>{{ t('journeys', 'Amenities') }}<textarea v-model="draft.amenities" maxlength="10000" rows="3" /></label>
			<div class="campsite-editor__actions">
				<NcButton type="primary" native-type="submit" :disabled="busy">{{ t('journeys', 'Save') }}</NcButton>
				<NcButton :disabled="busy" @click="$emit('cancel')">{{ t('journeys', 'Cancel') }}</NcButton>
			</div>
		</fieldset>
	</form>
</template>

<script>
import NcButton from '@nextcloud/vue/dist/Components/NcButton.js'

export default {
	name: 'CampsiteEditor',
	components: { NcButton },
	props: {
		entryId: { type: Number, required: true },
		campsite: { type: Object, default: null },
		entries: { type: Array, default: () => [] },
		busy: { type: Boolean, default: false },
	},
	data() {
		const place = this.campsite
		return {
			draft: {
				entryId: this.entryId,
				name: place?.name ?? '',
				lat: place?.lat ?? '',
				lon: place?.lon ?? '',
				nightlyPrice: place?.nightlyPrice ?? '',
				currency: place?.currency ?? '',
				amenities: place?.amenities ?? '',
			},
		}
	},
}
</script>

<style scoped>
.campsite-editor fieldset {
	border: 0;
	margin: 8px 0 0;
	min-width: 0;
	padding: 0;
}
.campsite-editor label {
	display: block;
	margin-bottom: 12px;
}
.campsite-editor :is(input, textarea, select) {
	box-sizing: border-box;
	display: block;
	width: 100%;
	margin-top: 4px;
}
.campsite-editor__grid, .campsite-editor__actions {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
}
.campsite-editor__grid > label {
	flex: 1 1 180px;
	min-width: 0;
}
</style>
