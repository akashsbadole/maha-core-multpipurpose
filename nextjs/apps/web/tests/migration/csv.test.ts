import assert from "node:assert";
import { describe, it } from "node:test";

function parseCsv(text: string): Record<string, string>[] {
  const lines = text.trim().split("\n");
  if (lines.length < 2) return [];
  const headers = lines[0].split(",").map((h) => h.trim().replace(/^"|"$/g, ""));
  const rows: Record<string, string>[] = [];
  for (let i = 1; i < lines.length; i++) {
    const values = lines[i].split(",").map((v) => v.trim().replace(/^"|"$/g, ""));
    const row: Record<string, string> = {};
    headers.forEach((h, idx) => {
      row[h] = values[idx] || "";
    });
    rows.push(row);
  }
  return rows;
}

describe("migration: CSV parsing", () => {
  it("parses simple CSV", () => {
    const csv = "name,phone\nAlice,123\nBob,456";
    const rows = parseCsv(csv);
    assert.strictEqual(rows.length, 2);
    assert.strictEqual(rows[0].name, "Alice");
    assert.strictEqual(rows[0].phone, "123");
    assert.strictEqual(rows[1].name, "Bob");
  });

  it("handles quoted fields", () => {
    const csv = '"name","phone"\n"Alice","123"';
    const rows = parseCsv(csv);
    assert.strictEqual(rows.length, 1);
    assert.strictEqual(rows[0].name, "Alice");
  });

  it("returns empty for single line", () => {
    assert.deepStrictEqual(parseCsv("name,phone"), []);
  });

  it("handles empty file", () => {
    assert.deepStrictEqual(parseCsv(""), []);
  });
});
