import { expect, test } from "@playwright/test";

/**
 * Demo data (SHOW_DEMO_DATA in tests/e2e/serve.sh): two current guarantees,
 * a public liability policy with a public certificate, one current
 * membership, and three team members without photos.
 */
test("a visitor finds how they are protected from the footer and checks the certificate", async ({
    page,
}) => {
    await page.goto("/");
    await page
        .getByRole("contentinfo")
        .getByRole("link", { name: "Your Protection" })
        .click();

    await expect(page).toHaveURL(/\/your-protection$/);
    await expect(page.getByRole("heading", { level: 1 })).toBeVisible();
    await expect(
        page.getByRole("heading", { name: "Guarantees", exact: true }),
    ).toBeVisible();
    await expect(page.getByText("Demo workmanship guarantee")).toBeVisible();
    // An ended offer is never shown.
    await expect(page.getByText("Demo expired offer")).toHaveCount(0);

    // Terms open from the keyboard.
    const terms = page.getByText("What is covered").first();
    await terms.focus();
    await page.keyboard.press("Enter");
    await expect(page.getByText("Covers sample defects")).toBeVisible();

    // Insurance: the policy number and certificate, as the owner made it public.
    await expect(page.getByText("DEMO-PL-0001")).toBeVisible();
    const certificate = page.getByRole("link", { name: /View certificate/ });
    const href = await certificate.getAttribute("href");
    expect(href).toMatch(/^\/insurance\/\d+\/certificate$/);
    const response = await page.request.get(href!);
    expect(response.status()).toBe(200);
    expect(response.headers()["content-type"]).toContain("application/pdf");

    // The expired employers' liability policy is not listed.
    await expect(page.getByText("DEMO-EL-0001")).toHaveCount(0);
});

test("the team appears on the home page with initials, and on the service pages they lead", async ({
    page,
}) => {
    await page.goto("/");
    const team = page.getByRole("region", { name: "Meet the team" });
    await expect(
        team.getByRole("heading", { name: "Demo Person A" }),
    ).toBeVisible();
    await expect(team.getByText("DA", { exact: true })).toBeVisible();

    await page.goto("/services/loft-conversions");
    const projectTeam = page.getByRole("region", {
        name: "Who will build your Loft Conversions",
    });
    await expect(
        projectTeam.getByRole("heading", { name: "Demo Person C" }),
    ).toBeVisible();
    // Demo Person B leads extensions and renovations, not lofts.
    await expect(
        projectTeam.getByRole("heading", { name: "Demo Person B" }),
    ).toHaveCount(0);

    // The compact protection panel links to the full page.
    await page
        .getByRole("link", { name: "How you are protected" })
        .first()
        .click();
    await expect(page).toHaveURL(/\/your-protection$/);
});

test("the quote form shows the protection panel beside it", async ({
    page,
}) => {
    await page.goto("/quote");
    const panel = page.getByRole("complementary", { name: "Your protection" });
    await expect(panel.getByText("Demo workmanship guarantee")).toBeVisible();
    await expect(
        panel.getByRole("link", { name: "How you are protected" }),
    ).toHaveAttribute("href", "/your-protection");
});
