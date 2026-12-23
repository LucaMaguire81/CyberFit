// One-off screenshot capture for CyberFit, run inside the Screenshots workflow.
import { chromium } from "playwright";
import { mkdirSync } from "node:fs";

const BASE = "http://127.0.0.1:9000";
const OUT = "screenshots";
mkdirSync(OUT, { recursive: true });

const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1280, height: 800 } });

async function shot(name, wait = 2000) {
  await page.waitForTimeout(wait);
  await page.screenshot({ path: `${OUT}/${name}.png`, fullPage: true });
  console.log("shot:", name);
}
async function goto(path, wait = 2000) {
  await page.goto(`${BASE}${path}`, { waitUntil: "domcontentloaded" });
  await page.waitForTimeout(wait);
}
async function login(email, password) {
  await page.goto(`${BASE}/php/main_pages/all_users/login.php`, { waitUntil: "domcontentloaded" });
  await page.fill('input[name="email"]', email);
  await page.fill('input[name="password"]', password);
  await page.click('button[name="login"]');
  await page.waitForLoadState("domcontentloaded");
  await page.waitForTimeout(1800);
}
async function logout() {
  await page.goto(`${BASE}/php/main_pages/all_users/logout.php`, { waitUntil: "domcontentloaded" });
  await page.waitForTimeout(800);
}

try {
  await goto("/");
  await shot("01-landing");
  await goto("/php/main_pages/all_users/about_us.php");
  await shot("02-about");
  await goto("/php/main_pages/all_users/signup.php");
  await shot("03-signup");
  await goto("/php/main_pages/all_users/login.php");
  await shot("04-login");

  await login("member@cyberfit.pt", "1234");
  await goto("/php/main_pages/members/reservations.php");
  await shot("05-member-reservations");
  await goto("/php/main_pages/members/personal_training.php");
  await shot("06-member-personal-training");
  await goto("/php/main_pages/members/equipment.php");
  await shot("07-member-equipment");
  await goto("/php/main_pages/members/trainers.php");
  await shot("08-member-trainers");
  await logout();

  await login("trainer@cyberfit.pt", "1234");
  await goto("/php/main_pages/trainers/trainer_dashboard.php");
  await shot("09-trainer-dashboard");
  await logout();

  await login("admin@cyberfit.pt", "p4s5w0rd");
  await goto("/php/main_pages/admins/admin_dashboard.php");
  await shot("10-admin-dashboard");
  await goto("/php/main_pages/admins/admin_catalog.php");
  await shot("11-admin-catalog");
  await goto("/php/main_pages/admins/admin_equipment.php");
  await shot("12-admin-equipment");
  await logout();
} catch (e) {
  console.error("ERROR:", e.message);
} finally {
  await browser.close();
}
