<template>
    <p v-if="!calendarWeeks.length" class="py-4 text-center">
        No forecast activity in this period.
    </p>

    <section class="mb-6" aria-label="Forecast calendar">
        <p class="mb-3 text-sm text-gray-600">
            Green weeks add money. Red weeks spend money. Stronger color means a
            larger weekly total. Tap a day for details.
        </p>
        <slot />
        <div
            v-for="month in calendarMonths"
            :key="month.start"
            class="forecast-month mb-6 rounded-lg border p-3"
        >
            <h2 class="mb-3 text-center text-lg font-medium">
                {{ month.label }}
            </h2>
            <div class="forecast-calendar-grid forecast-weekdays">
                <span v-for="day in weekdays" :key="day">{{ day }}</span>
            </div>
            <div class="forecast-calendar-grid">
                <template
                    v-for="(day, index) in month.days"
                    :key="day?.date ?? `${month.start}-empty-${index}`"
                >
                    <div
                        v-if="!day"
                        class="forecast-empty-day"
                        aria-hidden="true"
                    ></div>
                    <div
                        v-else
                        class="forecast-day relative rounded-md border"
                        :class="{
                            'forecast-day-active': hoveredDate === day.date,
                            'forecast-day-today': day.date === today,
                        }"
                        :style="dayStyle(day)"
                        @mouseenter="hoveredDate = day.date"
                        @mouseleave="hoveredDate = null"
                    >
                        <button
                            class="forecast-day-button"
                            type="button"
                            :disabled="!weekForDay(day)"
                            :aria-label="dayLabel(day)"
                            :aria-current="
                                day.date === today ? 'date' : undefined
                            "
                            @focus="hoveredDate = day.date"
                            @blur="hoveredDate = null"
                            @click="selectDay(day)"
                        >
                            <span>{{ day.number }}</span>
                            <span
                                v-if="weekForDay(day)"
                                class="forecast-day-total"
                            >
                                {{ compactDollars(weekForDay(day)!.total) }}
                            </span>
                        </button>
                        <ForecastWeekDetails
                            v-if="hoveredDate === day.date && weekForDay(day)"
                            class="forecast-tooltip"
                            :class="day.column > 3 ? 'right-0' : 'left-0'"
                            :week="weekForDay(day)!"
                        />
                    </div>
                </template>
            </div>
        </div>

        <!-- Inline card on wide screens; a bottom-sheet popup on phones. -->
        <div
            v-if="selectedWeek"
            class="forecast-popup-backdrop"
            aria-hidden="true"
            @click="closeSelected"
        ></div>
        <section
            v-if="selectedWeek"
            class="forecast-selected rounded-lg border p-4"
            aria-live="polite"
            aria-label="Week details"
        >
            <ForecastWeekDetails :week="selectedWeek" />
            <button
                ref="closeButton"
                class="forecast-close mt-3 w-full rounded-lg border px-3 py-2"
                type="button"
                @click="closeSelected"
            >
                Close
            </button>
        </section>
    </section>
</template>

<script setup lang="ts">
import { dollars } from "@/core/utilities/currency"
import type { DateTime } from "luxon"
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue"
import ForecastWeekDetails from "./ForecastWeekDetails.vue"
import { forecastISODate, forecastWeekStart, formatForecastDate } from "."
import type { ForecastWeek } from "."

const props = defineProps<{
    start: DateTime
    monthCount: number
    weeksByStart: Map<string, ForecastWeek>
}>()

const weekdays = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"]
const today = computed(() => forecastISODate(props.start))
const hoveredDate = ref<string | null>(null)
const selectedWeekStart = ref<string | null>(null)
const closeButton = ref<HTMLButtonElement | null>(null)

const calendarMonths = computed(() => {
    const firstMonth = props.start.startOf("month")

    return Array.from({ length: props.monthCount }, (_, index) => {
        const monthStart = firstMonth.plus({ months: index })
        const firstDayOffset = monthStart.weekday % 7
        const dayCount = monthStart.daysInMonth
        const cellCount = Math.ceil((firstDayOffset + dayCount) / 7) * 7
        const days = Array.from({ length: cellCount }, (_, cellIndex) => {
            const dayNumber = cellIndex - firstDayOffset + 1
            if (dayNumber < 1 || dayNumber > dayCount) return null

            const date = forecastISODate(
                monthStart.plus({ days: dayNumber - 1 })
            )
            return {
                date,
                number: dayNumber,
                weekStart: forecastWeekStart(date),
                column: cellIndex % 7,
            }
        })

        return {
            start: forecastISODate(monthStart),
            label: monthStart.toLocaleString({
                month: "long",
                year: "numeric",
            }),
            days,
        }
    })
})

const calendarWeeks = computed(() => {
    const starts = new Set(
        calendarMonths.value.flatMap((month) =>
            month.days.flatMap((day) => (day ? [day.weekStart] : []))
        )
    )
    return [...starts].flatMap((weekStart) => {
        const week = props.weeksByStart.get(weekStart)
        return week ? [week] : []
    })
})

const maxWeekMagnitude = computed(() =>
    Math.max(0, ...calendarWeeks.value.map((week) => Math.abs(week.total)))
)

const selectedWeek = computed(() =>
    calendarWeeks.value.find((week) => week.start === selectedWeekStart.value)
)

watch(
    () => props.monthCount,
    () => (selectedWeekStart.value = null)
)

function weekForDay(day: { weekStart: string }) {
    return props.weeksByStart.get(day.weekStart)
}

function dayStyle(day: { weekStart: string }) {
    const week = weekForDay(day)
    if (!week) return {}

    const magnitude = maxWeekMagnitude.value
        ? Math.abs(week.total) / maxWeekMagnitude.value
        : 0
    const color =
        week.total > 0
            ? "22, 163, 74"
            : week.total < 0
            ? "220, 38, 38"
            : "148, 163, 184"

    return {
        backgroundColor: `rgba(${color}, ${
            week.total ? 0.12 + magnitude * 0.32 : 0.16
        })`,
    }
}

function dayLabel(day: { date: string; weekStart: string }) {
    const week = weekForDay(day)
    const date =
        day.date === today.value
            ? `Today, ${formatForecastDate(day.date)}`
            : formatForecastDate(day.date)
    return week
        ? `${date}. Week of ${formatForecastDate(week.start)}: ${dollars(
              week.total
          )}. Select for payment details.`
        : date
}

function compactDollars(amount: number) {
    return new Intl.NumberFormat(undefined, {
        style: "currency",
        currency: "USD",
        notation: "compact",
        maximumFractionDigits: 1,
    }).format(amount)
}

async function selectDay(day: { weekStart: string }) {
    selectedWeekStart.value = day.weekStart
    // On phones the details open as a popup, so move focus into it.
    if (window.matchMedia?.("(max-width: 640px)").matches) {
        await nextTick()
        closeButton.value?.focus()
    }
}

function closeSelected() {
    selectedWeekStart.value = null
}

function closeOnEscape(event: KeyboardEvent) {
    if (event.key === "Escape") closeSelected()
}

onMounted(() => window.addEventListener("keydown", closeOnEscape))
onBeforeUnmount(() => window.removeEventListener("keydown", closeOnEscape))
</script>

<style scoped>
.forecast-month,
.forecast-selected {
    background-color: var(--color-background-soft);
    border-color: var(--color-border);
    color: var(--color-heading);
}

.forecast-close {
    border-color: var(--color-border);
    color: var(--color-heading);
}

.forecast-close:hover {
    background-color: var(--color-background-mute);
}

.forecast-calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 0.25rem;
}

.forecast-weekdays {
    margin-bottom: 0.25rem;
    color: var(--color-text);
    font-size: 0.75rem;
    text-align: center;
}

.forecast-day {
    min-width: 0;
    border-color: var(--color-border);
    color: var(--color-heading);
}

.forecast-day-active {
    z-index: 10;
    border-color: var(--color-border-hover);
}

.forecast-day-today {
    border-color: var(--color-border-hover);
    box-shadow: 0 0 0 2px #3b82f6;
}

.forecast-day-today .forecast-day-button > span:first-child {
    font-weight: 700;
}

.forecast-day-button {
    display: flex;
    width: 100%;
    min-height: 3.25rem;
    flex-direction: column;
    align-items: flex-start;
    justify-content: space-between;
    overflow: hidden;
    padding: 0.25rem;
    text-align: left;
}

.forecast-day-button:disabled {
    cursor: default;
}

.forecast-day-total {
    max-width: 100%;
    overflow: hidden;
    font-size: 0.625rem;
    line-height: 1rem;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.forecast-tooltip {
    position: absolute;
    top: calc(100% + 0.25rem);
    z-index: 20;
    width: 16rem;
    max-width: calc(100vw - 2rem);
    border: 1px solid var(--color-border);
    border-radius: 0.5rem;
    background-color: var(--color-background);
    color: var(--color-heading);
    padding: 0.75rem;
    box-shadow: 0 4px 12px rgb(0 0 0 / 15%);
    font-size: 0.75rem;
}

.forecast-popup-backdrop {
    display: none;
}

@media (max-width: 640px) {
    .forecast-tooltip {
        display: none;
    }

    .forecast-popup-backdrop {
        position: fixed;
        inset: 0;
        z-index: 40;
        display: block;
        background-color: rgb(0 0 0 / 40%);
    }

    .forecast-selected {
        position: fixed;
        right: 0;
        bottom: 0;
        left: 0;
        z-index: 50;
        max-height: 75vh;
        overflow-y: auto;
        border-bottom-right-radius: 0;
        border-bottom-left-radius: 0;
        box-shadow: 0 -4px 16px rgb(0 0 0 / 20%);
    }
}
</style>
