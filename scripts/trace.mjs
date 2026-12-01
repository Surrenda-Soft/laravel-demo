#!/usr/bin/env node
/**
 * Generate docs/TRACEABILITY.md from tests/acceptance + bugs/ (+ optional migrations/).
 *   npm run trace
 *   npm run trace -- --check             exit 1 if committed matrix is stale
 *   npm run trace -- --check-integrity   exit 1 if feature specs or test links have violations
 *   --root <dir>                         project root (default: parent of this script's folder)
 */
import {existsSync, mkdirSync, readFileSync, readdirSync, statSync, writeFileSync} from "node:fs";
import {dirname, join, relative, resolve} from "node:path";
import {fileURLToPath} from "node:url";

function walk(dir) {
  if (!existsSync(dir)) return [];
  return readdirSync(dir).flatMap((name) => {
    const p = join(dir, name);
    return statSync(p).isDirectory() ? walk(p) : [p];
  });
}

export function parseFrontmatter(raw) {
  const m = raw.match(/^---\s*\r?\n([\s\S]*?)\r?\n---\s*(?:\r?\n|$)/);
  if (!m) return {meta: null, body: raw, error: "missing JSON frontmatter"};
  try {
    return {meta: JSON.parse(m[1]), body: raw.slice(m[0].length), error: null};
  } catch (err) {
    return {meta: null, body: raw, error: `invalid JSON frontmatter (${err.message})`};
  }
}

/** Feature status vocabulary: draft (not scheduled), ready (being built or proven), shipped (in a release), retired (removed). */
export const FEATURE_STATUSES = ["draft", "ready", "shipped", "retired"];

function listFeatureFiles(root) {
  const dir = join(root, "tests", "acceptance");
  return walk(dir)
    .filter((p) => /F-\d+/i.test(p) && p.endsWith(".md"))
    .sort();
}

export function checkIntegrity(root) {
  const files = listFeatureFiles(root);
  const violations = [];
  const seenFeatureIds = new Map();
  let acCount = 0;
  let testLinkCount = 0;

  for (const filePath of files) {
    const rel = relative(root, filePath).replace(/\\/g, "/");
    const {meta, error} = parseFrontmatter(readFileSync(filePath, "utf8"));
    if (error || !meta || typeof meta !== "object" || Array.isArray(meta)) {
      violations.push(`${rel}: ${error || "frontmatter must be a JSON object"}`);
      continue;
    }

    const id = typeof meta.id === "string" ? meta.id.trim() : "";
    if (!id) {
      violations.push(`${rel}: missing or empty feature id`);
    } else if (seenFeatureIds.has(id)) {
      violations.push(`${rel}: duplicate feature id "${id}" (already defined in ${seenFeatureIds.get(id)})`);
    } else {
      seenFeatureIds.set(id, rel);
    }

    const status = typeof meta.status === "string" ? meta.status.trim() : "";
    if (!FEATURE_STATUSES.includes(status)) {
      violations.push(
        `${rel}: invalid status "${meta.status ?? ""}" (expected one of: ${FEATURE_STATUSES.join(", ")})`,
      );
    }

    const criteria = Array.isArray(meta.criteria) ? meta.criteria : [];
    const seenAcIds = new Set();
    for (const c of criteria) {
      acCount += 1;
      const acId = typeof c?.id === "string" ? c.id.trim() : "";
      if (!acId) {
        violations.push(`${rel}: acceptance criterion missing id`);
      } else if (seenAcIds.has(acId)) {
        violations.push(`${rel}: duplicate AC id "${acId}"`);
      } else {
        seenAcIds.add(acId);
      }

      if (Array.isArray(c?.tests)) {
        for (const t of c.tests) {
          const testRel = typeof t === "string" ? t.trim() : "";
          if (!testRel) {
            violations.push(`${rel} (${acId || "?"}): empty test path in criteria[].tests`);
            continue;
          }
          testLinkCount += 1;
          if (!existsSync(join(root, testRel))) {
            violations.push(`${rel} (${acId || "?"}): linked test file does not exist: ${testRel}`);
          }
        }
      }
    }
  }

  return {
    ok: violations.length === 0,
    featureCount: files.length,
    acCount,
    testLinkCount,
    violations,
  };
}

function listFeatures(root) {
  return listFeatureFiles(root)
    .map((p) => {
      const {meta} = parseFrontmatter(readFileSync(p, "utf8"));
      const status = String(meta?.status || "draft");
      return {
        path: relative(root, p).replace(/\\/g, "/"),
        id: meta?.id || null,
        title: meta?.title || "",
        status,
        statusValid: FEATURE_STATUSES.includes(status),
        userStory: meta?.userStory || "",
        criteria: Array.isArray(meta?.criteria) ? meta.criteria : [],
      };
    })
    .filter((f) => f.id)
    .sort((a, b) => String(a.id).localeCompare(String(b.id)));
}

function listBugs(root) {
  const dir = join(root, "bugs");
  if (!existsSync(dir)) return [];
  return readdirSync(dir)
    .filter((n) => /^BUG-/i.test(n) && n.endsWith(".md") && !/TEMPLATE/i.test(n))
    .map((n) => n.replace(/\.md$/i, ""))
    .sort();
}

function listMigrations(root) {
  const dir = join(root, "migrations");
  if (!existsSync(dir)) return [];
  return readdirSync(dir)
    .filter((n) => /^\d+/.test(n))
    .sort();
}

function layerCell(tests, layer) {
  const hits = (tests || []).filter((t) => String(t).includes(`/${layer}/`) || String(t).includes(`\\${layer}\\`));
  if (!hits.length) return "—";
  return hits.map((t) => `\`${t}\``).join("<br>");
}

export function render(features, bugs, migrations) {
  const lines = [
    "<!-- GENERATED by `npm run trace` from tests/acceptance and bugs/. Do not edit by hand. -->",
    "",
    "# Traceability matrix",
    "",
    "## Summary",
    "",
    `- Features: ${features.length}`,
    `- Status: ${FEATURE_STATUSES.map((s) => `${s} ${features.filter((f) => f.status === s).length}`).join(" · ")} · invalid ${features.filter((f) => !f.statusValid).length}`,
    `- Acceptance criteria: ${features.reduce((n, f) => n + f.criteria.length, 0)}`,
    `- Open bug files: ${bugs.length}`,
    `- Migration files: ${migrations.length}`,
    "",
    "## Requirements",
    "",
  ];
  for (const f of features) {
    const statusLabel = f.statusValid ? f.status : `invalid status: ${f.status}`;
    lines.push(`### ${f.id} — ${f.title || "(untitled)"} (${statusLabel})`, "");
    if (!f.statusValid) {
      lines.push(`> ⚠ Invalid status \`${f.status}\` — use draft, ready, shipped or retired (see docs/FEATURE-FILE-CONTRACT.md).`, "");
    }
    if (f.userStory) lines.push(`**User story:** ${f.userStory}`, "");
    lines.push("| AC | Criterion | Unit | Integ | UAT |", "| --- | --- | --- | --- | --- |");
    for (const c of f.criteria) {
      const text = String(c.text || "").replace(/\|/g, "\\|");
      lines.push(
        `| ${c.id || "?"} | ${text} | ${layerCell(c.tests, "unit")} | ${layerCell(c.tests, "integ")} | ${layerCell(c.tests, "uat")} |`,
      );
    }
    lines.push("");
  }
  if (bugs.length) {
    lines.push("## Bugs", "", ...bugs.map((b) => `- \`${b}\``), "");
  }
  if (migrations.length) {
    lines.push("## Migrations", "", ...migrations.map((m) => `- \`${m}\``), "");
  }
  return lines.join("\n");
}

export function generateTraceability(root) {
  return render(listFeatures(root), listBugs(root), listMigrations(root));
}

export function main(argv = process.argv) {
  const rootArg = argv.indexOf("--root");
  const root =
    rootArg > -1 && argv[rootArg + 1]
      ? resolve(argv[rootArg + 1])
      : join(dirname(fileURLToPath(import.meta.url)), "..");
  const out = join(root, "docs", "TRACEABILITY.md");

  if (argv.includes("--check-integrity")) {
    const result = checkIntegrity(root);
    if (!result.ok) {
      console.error(`Traceability integrity check failed (${result.violations.length} violation(s)):`);
      for (const v of result.violations) {
        console.error(`- ${v}`);
      }
      process.exit(1);
    }
    console.log(
      `Traceability integrity OK (${result.featureCount} features, ${result.acCount} ACs, ${result.testLinkCount} test links).`,
    );
    return;
  }

  const check = argv.includes("--check");
  const body = generateTraceability(root);
  if (check) {
    const current = existsSync(out) ? readFileSync(out, "utf8") : "";
    // CRLF vs LF is checkout noise (Windows core.autocrlf), not staleness.
    const norm = (s) => s.replace(/\r\n/g, "\n").replace(/\s+$/, "");
    if (norm(current) !== norm(body)) {
      console.error("docs/TRACEABILITY.md is stale. Run: npm run trace");
      process.exit(1);
    }
    console.log("docs/TRACEABILITY.md is up to date.");
    return;
  }
  mkdirSync(dirname(out), {recursive: true});
  writeFileSync(out, body.endsWith("\n") ? body : body + "\n", "utf8");
  console.log(`Wrote ${relative(root, out)}`);
}

if (process.argv[1] && resolve(process.argv[1]) === resolve(fileURLToPath(import.meta.url))) {
  main();
}
