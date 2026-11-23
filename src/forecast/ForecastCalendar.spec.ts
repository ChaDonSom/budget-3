import { mount } from "@vue/test-utils"
import { DateTime } from "luxon"
import { describe, expect, it } from "vitest"
import ForecastCalendar from "./ForecastCalendar.vue"
import { groupForecastByWeek } from "."

describe("ForecastCalendar", () => {
    it("renders and opens a week's details without errors", async () => {
        const weeks = groupForecastByWeek([
            { id: "a", date: "2026-11-19", name: "Pay", amount: 900 },
            { id: "b", date: "2026-11-20", name: "Rent", amount: -600 },
        ])
        const wrapper = mount(ForecastCalendar, {
            props: {
                start: DateTime.fromISO("2026-11-22"),
                monthCount: 1,
                weeksByStart: new Map(weeks.map((week) => [week.start, week])),
            },
        })

        await wrapper.find("button:not([disabled])").trigger("click")
        expect(wrapper.text()).toContain("Obligations")
    })
})
