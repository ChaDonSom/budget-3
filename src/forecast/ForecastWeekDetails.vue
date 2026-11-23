<template>
    <div>
        <p class="font-medium">Week of {{ formatForecastDate(week.start) }}</p>
        <dl class="forecast-subtotals my-2">
            <dt>Pay</dt>
            <dd>{{ dollars(subtotals.pay) }}</dd>
            <dt>Obligations</dt>
            <dd>{{ dollars(-subtotals.obligations) }}</dd>
            <dt class="forecast-subtotals-extra">Extra</dt>
            <dd class="forecast-subtotals-extra">{{ dollars(week.total) }}</dd>
        </dl>
        <ul>
            <li
                v-for="occurrence in week.occurrences"
                :key="occurrence.id"
                class="flex justify-between gap-3 py-0.5"
            >
                <span>
                    {{ formatForecastDate(occurrence.date) }}
                    {{ occurrence.name }}
                </span>
                <span class="shrink-0">{{ dollars(occurrence.amount) }}</span>
            </li>
        </ul>
    </div>
</template>

<script setup lang="ts">
import { dollars } from "@/core/utilities/currency"
import { computed } from "vue"
import { formatForecastDate, weekSubtotals } from "."
import type { ForecastWeek } from "."

const props = defineProps<{ week: ForecastWeek }>()

const subtotals = computed(() => weekSubtotals(props.week))
</script>

<style scoped>
.forecast-subtotals {
    display: grid;
    grid-template-columns: 1fr auto;
    column-gap: 0.75rem;
}

.forecast-subtotals dd {
    text-align: right;
}

.forecast-subtotals-extra {
    border-top: 1px solid var(--color-border);
    font-weight: 600;
    padding-top: 0.125rem;
}
</style>
