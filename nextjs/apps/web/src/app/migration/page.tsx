"use client";

import { useState } from "react";

export default function MigrationPage() {
  const [entity, setEntity] = useState("parties");
  const [csv, setCsv] = useState("");
  const [result, setResult] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  async function handleImport() {
    setLoading(true);
    setResult(null);
    try {
      const rows = parseCsv(csv);
      const res = await fetch(`/api/migration/${entity}`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ rows }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || "Import failed");
      setResult(`Imported ${data.processedRows}/${data.totalRows} rows (${data.errorRows} errors). Job ID: ${data.jobId}`);
    } catch (e) {
      setResult(`Error: ${(e as Error).message}`);
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="p-6 max-w-4xl mx-auto">
      <h1 className="text-2xl font-bold mb-4">Data Migration</h1>
      <p className="text-gray-600 mb-6">
        Paste CSV data from your Laravel export to migrate into this tenant.
      </p>

      <div className="mb-4">
        <label className="block text-sm font-medium mb-1">Entity Type</label>
        <select
          value={entity}
          onChange={(e) => setEntity(e.target.value)}
          className="border rounded px-3 py-2 w-full"
        >
          <option value="parties">Parties / Customers</option>
          <option value="items">Items / Products</option>
        </select>
      </div>

      <div className="mb-4">
        <label className="block text-sm font-medium mb-1">CSV Data (paste here)</label>
        <textarea
          value={csv}
          onChange={(e) => setCsv(e.target.value)}
          rows={12}
          className="border rounded px-3 py-2 w-full font-mono text-sm"
          placeholder="name,phone,email,address,gstin,openingBalance"
        />
      </div>

      <button
        onClick={handleImport}
        disabled={loading || !csv.trim()}
        className="bg-indigo-600 text-white px-4 py-2 rounded disabled:opacity-50"
      >
        {loading ? "Importing..." : "Import CSV"}
      </button>

      {result && (
        <div className="mt-4 p-3 bg-gray-100 rounded text-sm">{result}</div>
      )}
    </div>
  );
}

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
