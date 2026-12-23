"use client";

import { useAppStore } from "@/lib/store";
import { t } from "@/lib/i18n";

export function LanguageSwitcher() {
  const locale = useAppStore((s) => s.locale);
  const setLocale = useAppStore((s) => s.setLocale);

  const toggle = () => {
    setLocale(locale === "en" ? "hi" : "en");
  };

  return (
    <button
      onClick={toggle}
      className="text-xs px-2 py-1 rounded border border-zinc-300 hover:bg-zinc-50"
      title={t(locale, "switchLanguage")}
    >
      {locale === "en" ? "हिं" : "EN"}
    </button>
  );
}
