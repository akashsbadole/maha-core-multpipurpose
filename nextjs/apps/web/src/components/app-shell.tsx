"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { LanguageSwitcher } from "@/components/language-switcher";
import { logout } from "@/app/logout/action";
import { useAppStore } from "@/lib/store";
import { t } from "@/lib/i18n";

const NAV_KEYS = [
  { href: "/dashboard", key: "dashboard", icon: "grid" },
  { href: "/invoices", key: "invoices", icon: "file-text" },
  { href: "/invoices/new", key: "createInvoice", icon: "plus" },
  { href: "/parties", key: "customers", icon: "users" },
  { href: "/items", key: "itemsServices", icon: "package" },
  { href: "/payments", key: "payments", icon: "credit-card" },
  { href: "/credit-notes", key: "creditNotes", icon: "minus-circle" },
  { href: "/settings", key: "settings", icon: "settings" },
  { href: "/audit", key: "auditLog", icon: "shield-alert" },
  { href: "/support", key: "support", icon: "life-buoy" },
  { href: "/pharmacy", key: "pharmacy", icon: "pill" },
  { href: "/clinic", key: "clinic", icon: "heart" },
  { href: "/retail", key: "retail", icon: "shopping-cart" },
  { href: "/recurring", key: "recurring", icon: "refresh" },
  { href: "/reminders", key: "reminders", icon: "clock" },
  { href: "/coaching", key: "coaching", icon: "book" },
  { href: "/gym", key: "gym", icon: "dumbbell" },
  { href: "/society", key: "society", icon: "home" },
  { href: "/driving-school", key: "drivingSchool", icon: "car" },
  { href: "/broker", key: "broker", icon: "briefcase" },
  { href: "/photographer", key: "photographer", icon: "camera" },
  { href: "/builder", key: "builder", icon: "building" },
  { href: "/transport", key: "transport", icon: "truck" },
  { href: "/dairy", key: "dairy", icon: "droplet" },
  { href: "/agri", key: "agri", icon: "leaf" },
  { href: "/salon", key: "salon", icon: "scissors" },
  { href: "/events", key: "events", icon: "calendar" },
  { href: "/admin", key: "admin", icon: "settings" },
];

export function AppShell({ children }: { children: React.ReactNode }) {
  const open = useAppStore((s) => s.sidebarOpen);
  const setOpen = useAppStore((s) => s.setSidebarOpen);
  const locale = useAppStore((s) => s.locale);
  const pathname = usePathname();

  return (
    <div className="flex h-screen overflow-hidden">
      <aside
        className={`fixed inset-y-0 left-0 z-20 w-64 bg-white border-r border-zinc-200 transform transition-transform duration-200 ease-in-out ${
          open ? "translate-x-0" : "-translate-x-full"
        } sm:relative sm:translate-x-0 sm:static sm:inset-0 sm:auto sm:z-auto sm:border-0 sm:flex-col`}
      >
        <div className="flex items-center justify-between h-12 px-6 border-b border-zinc-200">
          <span className="font-semibold text-foreground">MahaCore</span>
          <LanguageSwitcher />
          <button
            onClick={() => setOpen(false)}
            className="sm:hidden rounded p-1.5 text-zinc-400 hover:text-foreground hover:bg-zinc-100 focus:outline-none"
            aria-label="Close sidebar"
          >
            <span className="sr-only">Close sidebar</span>
            <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
        <nav className="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
          {NAV_KEYS.map((item) => {
            const active = pathname === item.href;
            return (
              <Link
                key={item.href}
                href={item.href}
                className={`flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors ${
                  active
                    ? "bg-indigo-50 text-indigo-700"
                    : "text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900"
                }`}
              >
                <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  {item.icon === "grid" && (
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm16-2a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V4zm-16 4a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V8zm16 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V8z" />
                  )}
                  {item.icon === "file-text" && (
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                  )}
                  {item.icon === "plus" && (
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 4v16m8-8H4" />
                  )}
                  {item.icon === "users" && (
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.127-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.127-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0z" />
                  )}
                  {item.icon === "package" && (
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                  )}
                  {item.icon === "credit-card" && (
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002-2h2.586a1 1 0 011.707.293l5.414 5.414a1 1 0 01.293.707V21a2 2 0 01-2 2H7a2 2 0 01-2-2V7a2 2 0 012-2z" />
                  )}
                  {item.icon === "minus-circle" && (
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.859-3.207l-.309-.767c-.04-.102-.065-.212-.076-.326a2 2 0 00-.055-.412c-.013-.09-.033-.176-.06-.258a10 10 0 00-.314-.992c-.055-.18-.104-.357-.15-.53a10 10 0 00-.172-.993c-.046-.215-.076-.432-.085-.648a1.5 1.5 0 00-.09-.322c-.014-.08-.032-.157-.05-.235a1 1 0 00-.06-.26c-.01-.04-.026-.077-.04-.116a3 3 0 00-.055-.303c-.01-.066-.025-.13-.04-.195a4 4 0 00-.046-.255l-.001-.08c-.004-.06-.009-.119-.009-.181a1 1 0 00-.106-.356 1.4 1.4 0 00-.194-.457c-.04-.093-.089-.18-.143-.262a1 1 0 00-.137-.169c-.053-.074-.113-.142-.176-.203a2 2 0 00-.296-.272c-.073-.056-.15-.104-.23-.149a4 4 0 00-.468-.254c-.083-.037-.17-.064-.259-.093a6 6 0 00-.607-.193c-.114-.03-.233-.049-.353-.067a10 10 0 00-1.177-.095c-.363-.017-.73-.022-1.099-.022H6.412c.369 0 .735.006 1.099.022q.178.008.353.067c.198.049.392.099.579.154a6 6 0 00.607.193c.089.029.176.056.259.093a4 4 0 00.468.254c.08.045.158.094.23.149a2 2 0 00.296.272c.063.061.123.13.176.203q.067.096.137.169c.054.082.103.17.143.262a1.4 1.4 0 00.194.457c.033.125.066.25.106.356q.014.117.009.181l.001.08c.013.085.022.171.046.255q.021.06.04.116a1 1 0 00.06.26c.018.078.036.156.05.235a1.5 1.5 0 00.09.322c.009.216.039.433.085.648q.03.185.072.362a10 10 0 00.172.993c.11.342.217.67.314.992q.042.129.06.258a2 2 0 00.055.412c.011.115.036.225.076.326l.309.767c.642 1.54.32 3.207-1.859 3.207H5.062z" />
                  )}
                  {item.icon === "settings" && (
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 4.162 2.373a1.724 1.724 0 002.288 1.015c1.005 1.292-.822 3.176-1.719 3.176a5.34 5.34 0 00-1.581-.317c.231.625-.345 1.354-1.029 1.646-.869.376-1.865.15-2.739-.389a5.34 5.34 0 00-3.278 1.05c-.522 1.206-.561 2.537-.058 3.607a1.724 1.724 0 001.314 1.295c1.406 0 2.868-.894 3.342-2.121.809-1.691-.708-3.506-1.95-4.123a1.724 1.724 0 00-2.573-1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-4.162-2.373a1.724 1.724 0 00-2.288-1.015c-1.005-1.292.822-3.176 1.719-3.176a5.34 5.34 0 001.581.317c-.231-.625.345-1.354 1.029-1.646.869-.376 1.865-.15 2.739.389a5.34 5.34 0 003.278-1.05c.522-1.206.561-2.537.058-3.607a1.724 1.724 0 00-1.314-1.295z" />
                  )}
                  {item.icon === "shield-alert" && (
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                  )}
                  {item.icon === "life-buoy" && (
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                  )}
                  {item.icon === "pill" && (
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                  )}
                  {item.icon === "heart" && (
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                  )}
                  {item.icon === "shopping-cart" && (
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M3 3h2l.4 2m7 20l-7.6-7.6-1.4-1.4a5.5 5.5 0 017.794-1.134l-0.153 1.326c-.285-.286-.456-.685-.456-1.101a1.515 1.515 0 011.515-1.515h7.485c.416 0 .815.17 1.101.456l1.326-0.153c.449-.049.878-.127 1.134-.127a5.5 5.5 0 0111 0z" />
                  )}
                </svg>
                {t(locale, item.key)}
              </Link>
            );
          })}
        </nav>
        <div className="px-3 py-4 border-t border-zinc-200">
          <form action={logout} className="flex w-full items-center gap-2">
            <button type="submit" className="flex-1 rounded border border-zinc-300 bg-background px-3 py-2 text-sm text-zinc-600 hover:bg-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
              {t(locale, "signOut")}
            </button>
          </form>
        </div>
      </aside>

      <div className="flex-1 overflow-hidden relative">
        <header className="sticky top-0 z-10 bg-white border-b border-zinc-200 px-6 py-4 flex items-center justify-between sm:px-8">
          <button
            onClick={() => setOpen(!open)}
            className="sm:hidden rounded p-1.5 text-zinc-400 hover:text-foreground hover:bg-zinc-100 focus:outline-none"
            aria-label="Open sidebar"
          >
            <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>
        </header>
        <main className="flex-1 overflow-y-auto p-6 sm:p-8">{children}</main>
      </div>
    </div>
  );
}
