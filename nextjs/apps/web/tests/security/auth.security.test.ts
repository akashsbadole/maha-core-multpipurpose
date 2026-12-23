import assert from "node:assert";
import { describe, it } from "node:test";
import { createHmac } from "crypto";

function sha256(input: string): string {
  return createHmac("sha256", Buffer.alloc(0)).update(input).digest("hex");
}

function signShareToken(invoiceId: number, expiresAt: number): string {
  const secret = "dev-share-secret";
  const payload = `${invoiceId}|${expiresAt}`;
  const sig = createHmac("sha256", secret).update(payload).digest("base64url");
  return Buffer.from(`${payload}|${sig}`).toString("base64url");
}

function verifyShareToken(token: string): { invoiceId: number } | null {
  try {
    const decoded = Buffer.from(token, "base64url").toString("utf8");
    const [invoiceId, expiresAt, sig] = decoded.split("|");
    if (!invoiceId || !expiresAt || !sig) return null;
    if (Number(expiresAt) < Date.now()) return null;
    const secret = "dev-share-secret";
    const expected = createHmac("sha256", secret).update(`${invoiceId}|${expiresAt}`).digest("base64url");
    if (!timingSafeEqual(sig, expected)) return null;
    return { invoiceId: Number(invoiceId) };
  } catch {
    return null;
  }
}

function timingSafeEqual(a: string, b: string): boolean {
  if (a.length !== b.length) return false;
  let result = 0;
  for (let i = 0; i < a.length; i++) {
    result |= a.charCodeAt(i) ^ b.charCodeAt(i);
  }
  return result === 0;
}

describe("security: share token", () => {
  it("verifies a valid token", () => {
    const token = signShareToken(42, Date.now() + 3600000);
    const result = verifyShareToken(token);
    assert.ok(result);
    assert.strictEqual(result?.invoiceId, 42);
  });

  it("rejects expired token", () => {
    const token = signShareToken(42, Date.now() - 3600000);
    assert.strictEqual(verifyShareToken(token), null);
  });

  it("rejects tampered token", () => {
    const token = signShareToken(42, Date.now() + 3600000);
    const tampered = "x" + token.slice(1);
    assert.strictEqual(verifyShareToken(tampered), null);
  });

  it("rejects malformed token", () => {
    assert.strictEqual(verifyShareToken("not-a-token"), null);
    assert.strictEqual(verifyShareToken(""), null);
  });
});

describe("security: crypto helpers", () => {
  it("sha256 is deterministic", () => {
    assert.strictEqual(sha256("abc"), sha256("abc"));
    assert.notStrictEqual(sha256("abc"), sha256("abd"));
  });

  it("timingSafeEqual rejects different lengths", () => {
    assert.strictEqual(timingSafeEqual("abc", "abcd"), false);
  });

  it("timingSafeEqual detects single char difference", () => {
    assert.strictEqual(timingSafeEqual("abc", "abd"), false);
    assert.strictEqual(timingSafeEqual("abc", "abc"), true);
  });
});
