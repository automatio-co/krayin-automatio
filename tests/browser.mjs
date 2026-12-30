// Works the package in a real Krayin in a real browser. The calls to Automatio end at tests/fake-api.mjs.
//   node browser.mjs [address] [address of the stand-in] ; a Krayin with tests/demo.php done
import assert from "node:assert/strict";
import { mkdirSync } from "node:fs";
import { chromium } from "playwright";

const base = process.argv[2] ?? "http://127.0.0.1:8017";
const api = process.argv[3] ?? "http://127.0.0.1:8099";
mkdirSync("shots", { recursive: true });
const browser = await chromium.launch();
const problems = [];

async function signIn(name) {
  const page = await (await browser.newContext({ viewport: { width: 1440, height: 1000 } })).newPage();
  page.on("pageerror", (e) => problems.push(`${name}: ${e.message}`));
  await page.goto(`${base}/admin/login`);
  await page.locator("[name=email]").fill(`${name}@example.com`);
  await page.locator("[name=password]").fill("Automatio-demo-1");
  await page.locator("[name=password]").press("Enter");
  await page.waitForURL((url) => !url.pathname.endsWith("/login"));
  return page;
}
const panel = (page) => page.locator("details", { hasText: "Ask Automatio" });
const box = (page) => page.locator(".automatio-desk__text");
const calls = async () => (await fetch(`${api}/calls`)).json();
/** One call of the panel, as its script sends it. */
const send = (page, path, form, token = true) =>
  page.evaluate(
    async ([url, body, withToken]) => {
      const desk = document.querySelector("[data-fields]");
      const fields = withToken && desk ? JSON.parse(desk.dataset.fields) : {};
      const answer = await fetch(url, { method: "POST", headers: { Accept: "application/json" }, body: new URLSearchParams({ ...fields, ...body }) });
      return { status: answer.status, body: await answer.json().catch(() => null) };
    },
    [`${base}/admin/automatio/${path}`, form, token]
  );
const question = { do: "ask", kind: "research", text: "x", intent: "0123456789abcdef0123456789abcdef" };

const admin = await signIn("admin");
try {
  // Without a key the panel says so. A run before this one may have left a key.
  await admin.goto(`${base}/admin/settings/automatio`);
  const remove = admin.getByRole("button", { name: "Remove the key" });
  if (await remove.count()) {
    await remove.click();
    await admin.getByText("The key is removed.").first().waitFor();
  }
  await admin.goto(`${base}/admin/leads/view/1`);
  await panel(admin).locator("summary").click();
  await admin.getByRole("link", { name: "Set it up" }).click();

  // A wrong key is refused, the right one is kept and never sent back.
  await admin.locator("#automatio-key").fill("wrong-key");
  await admin.getByRole("button", { name: "Check and save" }).click();
  await admin.getByText(/not valid|does not accept/).first().waitFor();
  assert.equal(await remove.count(), 0);
  await admin.locator("#automatio-key").fill("test-key");
  await admin.getByRole("button", { name: "Check and save" }).click();
  await admin.getByText("The key works and is saved.").first().waitFor();
  assert.ok(!(await admin.content()).includes("test-key"), "the key is in the settings page");
  await admin.screenshot({ path: "shots/settings.png" });

  // Ask beside a lead, with the company and without the person.
  await admin.goto(`${base}/admin/leads/view/1`);
  assert.ok(!(await admin.content()).includes("test-key"), "the key is in the page of a lead");
  await panel(admin).locator("summary").click();
  await box(admin).fill("What does this company sell? [hostile]");
  await admin.getByRole("button", { name: "Add the company" }).click();
  assert.match(await box(admin).inputValue(), /Kettle Shop Demo, Berlin, DE/);
  await admin.getByRole("button", { name: "Ask", exact: true }).click();
  await admin.locator(".automatio-desk__answer").getByText("A heat pump moves heat").waitFor({ timeout: 30000 });
  const goal = (await calls()).filter((call) => call.method === "POST" && call.path.endsWith("/agent")).at(-1).body.goal;
  assert.doesNotMatch(goal, /Ana|ana@|555/);
  assert.equal(await admin.evaluate(() => window.automatioInjected), undefined);
  assert.equal(await admin.locator('.automatio-desk__answer script, .automatio-desk__answer img, .automatio-desk__answer a[href^="javascript"]').count(), 0);
  await admin.screenshot({ path: "shots/answer.png", fullPage: true });

  // The note shows in the list at once and after a reload, on this lead only.
  await admin.getByRole("button", { name: "Save as a note" }).click();
  await admin.getByText("Saved as a note.").waitFor();
  await admin.getByText("How it works: • It takes heat from the air • It gives heat to the house").first().waitFor();
  assert.ok(await admin.getByText("See the first source (https://example.com/one).").count());
  await admin.screenshot({ path: "shots/note.png", fullPage: true });
  await admin.goto(`${base}/admin/leads/view/1`);
  await admin.getByText("Heat pumps in short").first().waitFor();
  assert.equal(await admin.evaluate(() => window.automatioInjected), undefined);


  // A title that looks like code of the page is shown as it is and does not run.
  await admin.goto(`${base}/admin/leads/view/2`);
  await panel(admin).locator("summary").click();
  await box(admin).waitFor();
  assert.equal(await admin.getByText("Heat pumps in short").count(), 0);

  // Beside a person: read a page.
  await admin.goto(`${base}/admin/contacts/persons/view/1`);
  await panel(admin).locator("summary").click();
  await admin.getByRole("button", { name: "Read a page" }).click();
  await box(admin).fill("https://example.com/");
  await admin.getByRole("button", { name: "Ask", exact: true }).click();
  await admin.locator(".automatio-desk__answer").getByText("This page is for examples.").waitFor();

  // A task belongs to its record and its user. A call without the form token is refused.
  const mine = await send(admin, "person/1", question);
  assert.equal(mine.body.ok, true);
  assert.equal((await send(admin, "person/1", { do: "look", ref: mine.body.ref })).body.ok, true);
  assert.equal((await send(admin, "lead/1", { do: "look", ref: mine.body.ref })).body.ok, false);
  // Krayin answers a missing form token with 500 outside its debug mode, and with 419 in it.
  assert.ok([419, 500].includes((await send(admin, "person/1", question, false)).status));
  assert.equal((await send(admin, "user/1", question)).status, 404);

  // A salesperson who sees only own leads cannot use another one's, and cannot reach the key.
  const before = (await calls()).length;
  const sales = await signIn("sales");
  const tokenOf = (page) => page.evaluate(() => document.querySelector("meta[name=csrf-token]")?.content || document.querySelector("[name=_token]")?.value || "");
  await sales.goto(`${base}/admin/leads`);
  const refused = await send(sales, "lead/1", { ...question, _token: await tokenOf(sales) }, false);
  assert.ok([401, 403, 302].includes(refused.status) || refused.body?.ok !== true, `another one's lead: ${refused.status}`);
  assert.equal(refused.status, 403);
  await sales.goto(`${base}/admin/settings/automatio`);
  assert.equal(await sales.locator("#automatio-key").count(), 0);

  // Who may see leads but not ask gets no panel, and the call is refused.
  const reader = await signIn("reader");
  await reader.goto(`${base}/admin/leads/view/1`);
  await reader.getByText("Kettles for 12 offices").first().waitFor();
  assert.equal(await reader.getByText("Ask Automatio").count(), 0);
  const denied = await send(reader, "lead/1", { ...question, _token: await tokenOf(reader) }, false);
  assert.ok([401, 403].includes(denied.status), `without the right: ${denied.status}`);
  assert.equal((await calls()).length, before);

  await admin.goto(`${base}/admin/settings/automatio`);
  await remove.click();
  await admin.getByText("The key is removed.").first().waitFor();
  assert.deepEqual(problems, []);
  console.log("The package works in Krayin.");
} catch (error) {
  await admin.screenshot({ path: "shots/failed.png", fullPage: true });
  console.log(problems);
  throw error;
} finally {
  await browser.close();
}
