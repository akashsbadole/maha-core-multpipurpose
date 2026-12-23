"use client";

import { useState, useEffect } from "react";

const LOCALE_KEY = "mahacore-locale";

const initialLocale = (): "en" | "hi" => {
  if (typeof window === "undefined") return "en";
  const saved = localStorage.getItem(LOCALE_KEY);
  return saved === "en" || saved === "hi" ? saved : "en";
};

export function LanguageSwitcher() {
  const [locale, setLocale] = useState<"en" | "hi">(initialLocale);

  useEffect(() => {
    document.documentElement.lang = locale;
  }, [locale]);

  const toggle = () => {
    const next = locale === "en" ? "hi" : "en";
    setLocale(next);
    if (typeof window !== "undefined") localStorage.setItem(LOCALE_KEY, next);
  };

  return (
    <button
      onClick={toggle}
      className="text-xs px-2 py-1 rounded border border-zinc-300 hover:bg-zinc-50"
      title="Switch language"
    >
      {locale === "en" ? "हिं" : "EN"}
    </button>
  );
}
