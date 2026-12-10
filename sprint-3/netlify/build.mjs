import { copyFile, mkdir, readdir, rm } from "node:fs/promises";
import { extname } from "node:path";

const source = new URL("../public/", import.meta.url);
const output = new URL("./dist/", import.meta.url);

await rm(output, { recursive: true, force: true });
await mkdir(new URL("assets/", output), { recursive: true });

for (const name of ["index.html", "app.js", "style.css"]) {
  await copyFile(new URL(name, source), new URL(name, output));
}

const imageTypes = new Set([".svg", ".png", ".gif", ".webp", ".jpg", ".jpeg", ".ico"]);
const assets = await readdir(new URL("assets/", source), { withFileTypes: true });
for (const asset of assets) {
  if (asset.isFile() && imageTypes.has(extname(asset.name).toLowerCase())) {
    const name = "assets/" + asset.name;
    await copyFile(new URL(name, source), new URL(name, output));
  }
}
