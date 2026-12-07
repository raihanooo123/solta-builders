import { expect, test } from "@playwright/test";

/** The demo extension case study (tests/e2e/serve.sh seeds demo data). */
const project = "/projects/demo-single-storey-rear-extension-with-roof-lights";

test("a visitor reads a case study and asks for a quote for something similar", async ({
    page,
}) => {
    await page.goto(project);

    // Brief, key facts, the client's review and the build timeline.
    await expect(
        page.getByRole("heading", { name: "The brief" }),
    ).toBeVisible();
    await expect(
        page.getByText("The owners wanted a sociable kitchen"),
    ).toBeVisible();
    await expect(page.getByText("Floor area added")).toBeVisible();
    await expect(page.getByText("30 m²")).toBeVisible();
    await expect(
        page.getByRole("heading", { name: "What the client said" }),
    ).toBeVisible();
    await expect(
        page.getByText(/Our new kitchen extension is exactly what we wanted/),
    ).toBeVisible();

    const timeline = page.getByRole("region", { name: "Build timeline" });
    await expect(timeline.getByRole("listitem")).toHaveCount(4);
    await expect(
        timeline.getByRole("heading", { name: "Foundations and slab" }),
    ).toBeVisible();

    // "Planning a similar project?" opens the quote form with the service chosen and the project noted.
    const band = page.getByRole("region", {
        name: "Planning a similar project?",
    });
    await band.getByRole("link").first().click();

    await expect(page).toHaveURL(/\/quote\?/);
    const params = new URL(page.url()).searchParams;
    expect(params.get("project")).toBe(
        "demo-single-storey-rear-extension-with-roof-lights",
    );
    expect(params.get("service")).toMatch(/^\d+$/);
    const note = page.getByText("Asking about something like:");
    await expect(note).toBeVisible();
    await expect(
        page.getByText("Single-storey rear extension with roof lights"),
    ).toBeVisible();

    // The visitor can take the project off their request.
    await page
        .getByRole("button", {
            name: /Remove “Single-storey rear extension with roof lights”/,
        })
        .click();
    await expect(note).toHaveCount(0);
});
