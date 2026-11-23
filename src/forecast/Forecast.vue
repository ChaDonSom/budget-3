<template>
    <main class="mx-auto max-w-2xl px-4 pb-20">
        <h1 class="pt-4 pb-2 text-2xl">Forecast</h1>
        <p class="mb-5 text-gray-600">
            Scheduled payments, grouped by pay week. Use the calendar for a
            color-coded view of upcoming totals.
        </p>

        <p v-if="!auth.authenticated" class="py-8 text-center">
            Log in to view your forecast.
        </p>
        <p v-else-if="loading" class="py-8 text-center">Loading forecast…</p>
        <p v-else-if="loadError" class="py-8 text-center text-red-600">
            Could not load your forecast.
        </p>
        <template v-else>
            <section class="forecast-income mb-5 rounded-lg border p-4">
                <h2 class="mb-1 text-lg font-medium">Expected weekly income</h2>
                <p class="mb-3 text-sm text-gray-600">
                    Forecast-only estimate. It does not change your accounts or
                    home page. Saved in this browser for your account.
                </p>
                <div class="flex flex-wrap gap-3">
                    <label class="forecast-income-field">
                        <span>Amount each week</span>
                        <span class="flex items-center gap-2">
                            <span aria-hidden="true">$</span>
                            <input
                                v-model="weeklyIncomeInput"
                                aria-label="Expected income amount each week"
                                class="forecast-income-input"
                                type="number"
                                min="0"
                                step="0.01"
                                inputmode="decimal"
                                placeholder="0.00"
                            />
                        </span>
                    </label>
                    <label class="forecast-income-field">
                        <span>Pay day</span>
                        <select
                            v-model.number="incomeWeekday"
                            aria-label="Expected weekly income pay day"
                            class="forecast-income-input"
                        >
                            <option
                                v-for="day in incomeWeekdays"
                                :key="day.value"
                                :value="day.value"
                            >
                                {{ day.label }}
                            </option>
                        </select>
                    </label>
                </div>
                <p
                    v-if="hasIncomeInput && !validIncomeInput"
                    class="mt-2 text-sm text-red-600"
                    role="alert"
                >
                    Enter a valid income amount of zero or more.
                </p>
                <p
                    v-if="incomeSettingsError"
                    class="mt-2 text-sm text-red-600"
                    role="alert"
                >
                    {{ incomeSettingsError }}
                </p>
            </section>

            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex gap-2" role="group" aria-label="Forecast view">
                    <button
                        class="forecast-button rounded-lg border px-3 py-2"
                        :aria-pressed="view === 'list'"
                        type="button"
                        @click="view = 'list'"
                    >
                        List
                    </button>
                    <button
                        class="forecast-button rounded-lg border px-3 py-2"
                        :aria-pressed="view === 'calendar'"
                        type="button"
                        @click="view = 'calendar'"
                    >
                        Calendar
                    </button>
                </div>
                <div
                    v-if="view === 'calendar'"
                    class="flex gap-2"
                    role="group"
                    aria-label="Calendar range"
                >
                    <button
                        v-for="months in [1, 2, 3]"
                        :key="months"
                        class="forecast-button rounded-lg border px-3 py-2"
                        :aria-pressed="monthCount === months"
                        type="button"
                        @click="monthCount = months"
                    >
                        {{ months }} mo
                    </button>
                </div>
            </div>

            <ForecastCalendar
                v-if="view === 'calendar'"
                :start="start"
                :month-count="monthCount"
                :weeks-by-start="calendarWeeksByStart"
            >
                <p
                    v-if="completedUpdatesError"
                    class="mb-3 text-sm text-red-600"
                    role="status"
                >
                    Couldn't load completed payments, so some week totals may be
                    missing payments that were already made.
                </p>
            </ForecastCalendar>

            <template v-if="view === 'list'">
                <p v-if="!weeks.length" class="py-8 text-center">
                    No forecast activity in this period.
                </p>

                <section
                    v-for="week in weeks"
                    :key="week.start"
                    class="forecast-card mb-5 rounded-lg border"
                >
                    <h2 class="forecast-divider border-b px-4 py-3 font-medium">
                        Week of {{ week.label }}
                    </h2>
                    <ul>
                        <li
                            v-for="occurrence in week.occurrences"
                            :key="occurrence.id"
                            class="flex items-center gap-3 px-4 py-3"
                        >
                            <time class="forecast-muted w-20 shrink-0">
                                {{ formatForecastDate(occurrence.date) }}
                            </time>
                            <span class="min-w-0 flex-1">{{
                                occurrence.name
                            }}</span>
                            <span class="shrink-0 text-right">
                                {{ dollars(occurrence.amount) }}
                            </span>
                        </li>
                    </ul>
                    <p
                        class="forecast-divider flex justify-between border-t px-4 py-3 font-medium"
                    >
                        <span>Week total</span>
                        <span>{{ dollars(week.total) }}</span>
                    </p>
                </section>

                <button
                    class="forecast-button w-full rounded-lg border px-4 py-3 font-medium"
                    type="button"
                    @click="extendForecast"
                >
                    Show next year
                </button>
            </template>
        </template>
    </main>
</template>

<script setup lang="ts">
import { dollars } from "@/core/utilities/currency"
import { useAuth } from "@/core/users/auth"
import { useAccountsStore } from "@/store/accounts"
import type {
    BatchUpdatesPaginator,
    BatchUpdateWithAccounts,
} from "@/store/batchUpdates"
import axios from "axios"
import { DateTime } from "luxon"
import { computed, onMounted, ref, watch } from "vue"
import ForecastCalendar from "./ForecastCalendar.vue"
import {
    completedOccurrences,
    forecastCalendarStart,
    forecastISODate,
    forecastOccurrences,
    formatForecastDate,
    groupForecastByWeek,
    weeklyIncomeOccurrences,
} from "."
import type { ForecastWeekday } from "."

const auth = useAuth()
const accounts = useAccountsStore()
const loading = ref(true)
const loadError = ref(false)
const view = ref<"list" | "calendar">("list")
const monthCount = ref(3)
const completedUpdates = ref<BatchUpdateWithAccounts[]>([])
const completedUpdatesError = ref(false)
const weeklyIncomeInput = ref<number | string>("")
const incomeWeekday = ref<ForecastWeekday>(3)
const incomeSettingsReady = ref(false)
const incomeSettingsError = ref("")
const start = DateTime.now().startOf("day")
const calendarStart = forecastCalendarStart(start)
const end = ref(start.plus({ years: 1 }))
const incomeWeekdays: { label: string; value: ForecastWeekday }[] = [
    { label: "Sunday", value: 7 },
    { label: "Monday", value: 1 },
    { label: "Tuesday", value: 2 },
    { label: "Wednesday", value: 3 },
    { label: "Thursday", value: 4 },
    { label: "Friday", value: 5 },
    { label: "Saturday", value: 6 },
]
const incomeSettingsKey = computed(
    () => `forecast-weekly-income-${auth.user?.id ?? "guest"}`
)

const hasIncomeInput = computed(
    () => String(weeklyIncomeInput.value).trim() !== ""
)

const validIncomeInput = computed(() => {
    if (!hasIncomeInput.value) return true
    const amount = Number(weeklyIncomeInput.value)
    return Number.isFinite(amount) && amount >= 0
})

const weeklyIncomeAmount = computed(() => {
    if (!validIncomeInput.value || !hasIncomeInput.value) return 0
    return Number(weeklyIncomeInput.value)
})

const occurrences = computed(() => [
    ...forecastOccurrences(accounts.values, start, end.value),
    ...weeklyIncomeOccurrences(
        weeklyIncomeAmount.value,
        incomeWeekday.value,
        start,
        end.value
    ),
])

const weeks = computed(() => groupForecastByWeek(occurrences.value))

const calendarWeeksByStart = computed(
    () =>
        new Map(
            groupForecastByWeek([
                ...forecastOccurrences(
                    accounts.values,
                    calendarStart,
                    end.value
                ),
                ...completedOccurrences(completedUpdates.value),
                ...weeklyIncomeOccurrences(
                    weeklyIncomeAmount.value,
                    incomeWeekday.value,
                    calendarStart,
                    end.value
                ),
            ]).map((week) => [week.start, week])
        )
)

function extendForecast() {
    end.value = end.value.plus({ years: 1 })
}

function isForecastWeekday(value: unknown): value is ForecastWeekday {
    return (
        typeof value === "number" &&
        Number.isInteger(value) &&
        value >= 1 &&
        value <= 7
    )
}

function isSavedIncomeSettings(
    value: unknown
): value is { amount: string; weekday: ForecastWeekday } {
    if (
        typeof value !== "object" ||
        value === null ||
        !("amount" in value) ||
        !("weekday" in value)
    ) {
        return false
    }

    const amount: unknown = Reflect.get(value, "amount")
    const weekday: unknown = Reflect.get(value, "weekday")
    return (
        typeof amount === "string" &&
        (amount.trim() === "" ||
            (Number.isFinite(Number(amount)) && Number(amount) >= 0)) &&
        isForecastWeekday(weekday)
    )
}

function loadIncomeSettings() {
    try {
        const saved = localStorage.getItem(incomeSettingsKey.value)
        if (saved) {
            const settings: unknown = JSON.parse(saved)
            if (!isSavedIncomeSettings(settings)) {
                throw new Error("Saved weekly income settings are invalid.")
            }

            weeklyIncomeInput.value = settings.amount.trim()
                ? Number(settings.amount)
                : ""
            incomeWeekday.value = settings.weekday
        }
    } catch (error) {
        incomeSettingsError.value =
            "Could not load saved income settings from this browser."
        console.error("Could not load forecast income settings.", error)
    } finally {
        incomeSettingsReady.value = true
    }
}

watch([weeklyIncomeInput, incomeWeekday], () => {
    if (!incomeSettingsReady.value) return
    if (!validIncomeInput.value) return

    try {
        localStorage.setItem(
            incomeSettingsKey.value,
            JSON.stringify({
                amount: String(weeklyIncomeInput.value),
                weekday: incomeWeekday.value,
            })
        )
        incomeSettingsError.value = ""
    } catch (error) {
        incomeSettingsError.value =
            "Could not save income settings in this browser."
        console.error("Could not save forecast income settings.", error)
    }
})

// Fetch through the forecast end, not just today: a payment processed before
// its scheduled date is no longer pending but still belongs to that week.
// On failure the calendar still works from pending updates alone.
async function loadCompletedUpdates() {
    try {
        completedUpdates.value = await fetchCompletedUpdates()
    } catch (error) {
        completedUpdatesError.value = true
        console.error(error)
    }
}

async function fetchCompletedUpdates() {
    const dateRange = JSON.stringify([
        forecastISODate(calendarStart),
        forecastISODate(end.value),
    ])
    const updates: BatchUpdateWithAccounts[] = []
    let page = 1
    let lastPage = 1
    do {
        const { data } = await axios.get<BatchUpdatesPaginator>(
            "/api/batch-updates",
            { params: { date_range: dateRange, page } }
        )
        updates.push(...data.data)
        lastPage = data.last_page
        page++
    } while (page <= lastPage)
    return updates
}

onMounted(async () => {
    if (!auth.authenticated) {
        loading.value = false
        return
    }

    loadIncomeSettings()

    try {
        await Promise.all([accounts.fetchData(), loadCompletedUpdates()])
    } catch (error) {
        loadError.value = true
        throw error
    } finally {
        loading.value = false
    }
})
</script>

<style scoped>
.forecast-card {
    background-color: var(--color-background-soft);
    border-color: var(--color-border);
    color: var(--color-heading);
}

.forecast-divider {
    border-color: var(--color-border);
}

.forecast-muted {
    color: var(--color-text);
}

.forecast-button {
    border-color: var(--color-border);
    color: var(--color-heading);
}

.forecast-button:hover {
    background-color: var(--color-background-mute);
}

.forecast-button[aria-pressed="true"] {
    background-color: var(--color-background-mute);
    border-color: var(--color-border-hover);
}

.forecast-income {
    background-color: var(--color-background-soft);
    border-color: var(--color-border);
    color: var(--color-heading);
}

.forecast-income-field {
    display: flex;
    min-width: 9rem;
    flex: 1;
    flex-direction: column;
    gap: 0.25rem;
    font-size: 0.875rem;
}

.forecast-income-input {
    min-height: 2.5rem;
    width: 100%;
    border: 1px solid var(--color-border);
    border-radius: 0.375rem;
    background-color: var(--color-background);
    color: var(--color-heading);
    padding: 0.375rem 0.5rem;
}
</style>
