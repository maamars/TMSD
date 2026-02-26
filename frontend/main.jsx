import React, { useMemo, useState } from "https://esm.sh/react@18";
import { createRoot } from "https://esm.sh/react-dom@18/client";
import {
  FiHome,
  FiChevronDown,
  FiFileText,
  FiBarChart2,
  FiUsers,
  FiMenu,
  FiX,
  FiFolder,
  FiShield,
} from "https://esm.sh/react-icons/fi";

/**
 * Sidebar demo (no-backend)
 * - React functional components
 * - Tailwind CSS (CDN)
 * - Icons (react-icons via ESM CDN)
 *
 * Expand/collapse logic:
 * - `openGroups` keeps track of which collapsible parents are expanded.
 * - Clicking a parent toggles its boolean in `openGroups`.
 * Active state:
 * - `activeKey` stores the currently selected menu key.
 * - Clicking any leaf item sets `activeKey`.
 * Mobile behavior:
 * - `mobileOpen` controls whether the sidebar drawer is open on small screens.
 * - Overlay click closes it.
 */

function cx(...classes) {
  return classes.filter(Boolean).join(" ");
}

function SidebarHeader() {
  return (
    <div className="px-4 pt-5 pb-4 border-b border-white/10">
      <div className="flex items-center gap-3">
        {/* NCIP Logo (from your PHP project /img folder). Space is URL-encoded. */}
        <div className="h-11 w-11 rounded-full bg-white/15 ring-1 ring-white/20 overflow-hidden flex items-center justify-center">
          <img
            src="../img/NCIP%20LOGO.png"
            alt="NCIP Logo"
            className="h-full w-full object-contain p-1 bg-white/90"
            onError={(e) => {
              // Graceful fallback if the image path changes
              e.currentTarget.style.display = "none";
            }}
          />
        </div>
        <div className="min-w-0">
          <div className="text-white font-semibold leading-5 truncate">
            TMSD System
          </div>
          <div className="text-white/80 text-xs leading-4 truncate">
            AD Records System
          </div>
        </div>
      </div>
      <div className="mt-3 rounded-lg bg-white/10 px-3 py-2 ring-1 ring-white/10">
        <div className="text-white text-sm font-semibold leading-5">
          AD Records System
        </div>
        <div className="text-white/80 text-xs leading-4">
          Ancestral Domain – Region IX
        </div>
      </div>
    </div>
  );
}

function SidebarItem({ icon: Icon, label, active, onClick, depth = 0 }) {
  return (
    <button
      type="button"
      onClick={onClick}
      className={cx(
        "w-full text-left flex items-center gap-3 rounded-lg px-3 py-2.5 transition",
        depth > 0 ? "pl-10" : "",
        active
          ? "bg-white/12 ring-1 ring-white/15 text-white"
          : "text-white/90 hover:bg-white/10 hover:text-white"
      )}
    >
      <span
        className={cx(
          "inline-flex h-8 w-8 items-center justify-center rounded-md",
          active ? "bg-white/10" : "bg-white/5"
        )}
      >
        <Icon className="h-4.5 w-4.5" />
      </span>
      <span className="text-sm font-medium">{label}</span>
      {active && (
        <span className="ml-auto h-2 w-2 rounded-full bg-gov-300 shadow-sm" />
      )}
    </button>
  );
}

function SidebarGroup({
  icon: Icon,
  label,
  isOpen,
  onToggle,
  children,
  activeChild,
}) {
  return (
    <div className="space-y-1">
      <button
        type="button"
        onClick={onToggle}
        className={cx(
          "w-full text-left flex items-center gap-3 rounded-lg px-3 py-2.5 transition",
          activeChild
            ? "bg-white/10 ring-1 ring-white/10 text-white"
            : "text-white/90 hover:bg-white/10 hover:text-white"
        )}
        aria-expanded={isOpen}
      >
        <span
          className={cx(
            "inline-flex h-8 w-8 items-center justify-center rounded-md",
            activeChild ? "bg-white/10" : "bg-white/5"
          )}
        >
          <Icon className="h-4.5 w-4.5" />
        </span>
        <span className="text-sm font-semibold">{label}</span>
        <span className="ml-auto">
          <FiChevronDown
            className={cx(
              "h-4.5 w-4.5 transition-transform",
              isOpen ? "rotate-180" : "rotate-0"
            )}
          />
        </span>
      </button>

      {/* Collapsible panel: max-height transition for a smooth government-style UI feel */}
      <div
        className={cx(
          "overflow-hidden transition-[max-height] duration-300 ease-in-out",
          isOpen ? "max-h-96" : "max-h-0"
        )}
      >
        <div className="pt-1 space-y-1">{children}</div>
      </div>
    </div>
  );
}

function Sidebar({
  mobileOpen,
  setMobileOpen,
  activeKey,
  setActiveKey,
}) {
  const menu = useMemo(
    () => ({
      dashboard: { label: "Dashboard", icon: FiHome },
      adGroup: {
        label: "Rights to Ancestral Domains",
        icon: FiFolder,
        items: [
          { key: "ad", label: "Ancestral Domains (AD)", icon: FiFileText },
          { key: "adsdpp", label: "ADSDPP", icon: FiFileText },
          { key: "fpic", label: "FPIC", icon: FiShield },
          { key: "crmdp", label: "CRMDP", icon: FiFileText },
          { key: "epr", label: "EPR", icon: FiFileText },
        ],
      },
      selfGov: { label: "Rights to Self-Governance and Empowerment", icon: FiUsers },
      socialJustice: { label: "Rights to Social Justice and Human Rights", icon: FiUsers },
      cultural: { label: "Rights to Cultural Integrity", icon: FiUsers },
      reports: { label: "Reports", icon: FiBarChart2 },
      proponents: { label: "Proponents (FPIC)", icon: FiUsers },
    }),
    []
  );

  // Collapsible group state
  const [openGroups, setOpenGroups] = useState(() => ({
    adGroup: true,
  }));

  const isActiveInAdGroup = useMemo(() => {
    return menu.adGroup.items.some((i) => i.key === activeKey);
  }, [activeKey, menu.adGroup.items]);

  function select(key) {
    setActiveKey(key);
    // Close drawer on mobile after selecting an item
    setMobileOpen(false);
  }

  function toggleGroup(groupKey) {
    setOpenGroups((prev) => ({ ...prev, [groupKey]: !prev[groupKey] }));
  }

  return (
    <>
      {/* Mobile overlay */}
      <div
        className={cx(
          "fixed inset-0 bg-black/40 z-40 md:hidden transition-opacity",
          mobileOpen ? "opacity-100 pointer-events-auto" : "opacity-0 pointer-events-none"
        )}
        onClick={() => setMobileOpen(false)}
        aria-hidden={!mobileOpen}
      />

      <aside
        className={cx(
          "fixed md:sticky top-0 left-0 z-50 md:z-10 h-screen w-[290px] md:w-[300px]",
          "bg-gradient-to-b from-gov-900 to-gov-950 text-white shadow-soft",
          "transform transition-transform duration-300 md:translate-x-0",
          mobileOpen ? "translate-x-0" : "-translate-x-full md:translate-x-0"
        )}
      >
        <SidebarHeader />

        <nav className="px-3 py-4 space-y-1.5">
          <SidebarItem
            icon={menu.dashboard.icon}
            label={menu.dashboard.label}
            active={activeKey === "dashboard"}
            onClick={() => select("dashboard")}
          />

          <SidebarGroup
            icon={menu.adGroup.icon}
            label={menu.adGroup.label}
            isOpen={openGroups.adGroup}
            onToggle={() => toggleGroup("adGroup")}
            activeChild={isActiveInAdGroup}
          >
            {menu.adGroup.items.map((it) => (
              <SidebarItem
                key={it.key}
                icon={it.icon}
                label={it.label}
                active={activeKey === it.key}
                onClick={() => select(it.key)}
                depth={1}
              />
            ))}
          </SidebarGroup>

          <SidebarItem
            icon={menu.selfGov.icon}
            label={menu.selfGov.label}
            active={activeKey === "selfGov"}
            onClick={() => select("selfGov")}
          />
          <SidebarItem
            icon={menu.socialJustice.icon}
            label={menu.socialJustice.label}
            active={activeKey === "socialJustice"}
            onClick={() => select("socialJustice")}
          />
          <SidebarItem
            icon={menu.cultural.icon}
            label={menu.cultural.label}
            active={activeKey === "cultural"}
            onClick={() => select("cultural")}
          />
          <SidebarItem
            icon={menu.reports.icon}
            label={menu.reports.label}
            active={activeKey === "reports"}
            onClick={() => select("reports")}
          />
          <SidebarItem
            icon={menu.proponents.icon}
            label={menu.proponents.label}
            active={activeKey === "proponents"}
            onClick={() => select("proponents")}
          />
        </nav>

        <div className="mt-auto px-4 pb-5">
          <div className="rounded-xl bg-white/8 ring-1 ring-white/10 px-3 py-3">
            <div className="text-xs text-white/80">NCIP-like Dashboard UI</div>
            <div className="text-sm font-semibold">Green government theme</div>
          </div>
        </div>
      </aside>
    </>
  );
}

function TopBar({ onOpen }) {
  return (
    <div className="sticky top-0 z-20 md:hidden bg-white/90 backdrop-blur border-b border-slate-200">
      <div className="px-4 py-3 flex items-center justify-between">
        <button
          type="button"
          className="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-700 shadow-sm hover:bg-slate-50"
          onClick={onOpen}
        >
          <FiMenu />
          <span className="text-sm font-semibold">Menu</span>
        </button>
        <div className="text-sm font-semibold text-slate-800">AD Records System</div>
      </div>
    </div>
  );
}

function Page({ activeKey }) {
  const titleMap = {
    dashboard: "Dashboard",
    ad: "Ancestral Domains (AD)",
    adsdpp: "ADSDPP",
    fpic: "FPIC",
    crmdp: "CRMDP",
    epr: "EPR",
    selfGov: "Rights to Self-Governance and Empowerment",
    socialJustice: "Rights to Social Justice and Human Rights",
    cultural: "Rights to Cultural Integrity",
    reports: "Reports",
    proponents: "Proponents (FPIC)",
  };

  const title = titleMap[activeKey] || "Dashboard";

  return (
    <div className="p-4 md:p-8">
      <div className="max-w-5xl">
        <div className="text-xs font-semibold tracking-wide text-gov-700 uppercase">
          AD Records System
        </div>
        <h1 className="mt-1 text-2xl md:text-3xl font-bold text-slate-900">
          {title}
        </h1>
        <p className="mt-2 text-slate-600">
          This is a sample content area to demonstrate layout integration. Clicking
          menu items updates the active state.
        </p>

        <div className="mt-6 grid gap-4 md:grid-cols-2">
          <div className="rounded-2xl bg-white p-5 shadow-soft ring-1 ring-slate-100">
            <div className="flex items-center justify-between">
              <div className="text-sm font-semibold text-slate-900">Quick Summary</div>
              <span className="text-xs rounded-full bg-gov-50 text-gov-800 px-2 py-1 ring-1 ring-gov-100">
                Active
              </span>
            </div>
            <div className="mt-3 text-sm text-slate-600">
              Use this space for KPI cards, stats, and announcements typical of a
              government information system dashboard.
            </div>
          </div>

          <div className="rounded-2xl bg-white p-5 shadow-soft ring-1 ring-slate-100">
            <div className="text-sm font-semibold text-slate-900">Activity</div>
            <ul className="mt-3 space-y-2 text-sm text-slate-600">
              <li className="flex items-center gap-2">
                <span className="h-2 w-2 rounded-full bg-gov-500" />
                Sidebar supports collapsible sections
              </li>
              <li className="flex items-center gap-2">
                <span className="h-2 w-2 rounded-full bg-gov-500" />
                Active menu item is highlighted
              </li>
              <li className="flex items-center gap-2">
                <span className="h-2 w-2 rounded-full bg-gov-500" />
                Mobile drawer with overlay + hamburger
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  );
}

function App() {
  const [mobileOpen, setMobileOpen] = useState(false);
  const [activeKey, setActiveKey] = useState("dashboard");

  return (
    <div className="min-h-screen">
      <TopBar onOpen={() => setMobileOpen(true)} />

      <div className="flex">
        <Sidebar
          mobileOpen={mobileOpen}
          setMobileOpen={setMobileOpen}
          activeKey={activeKey}
          setActiveKey={setActiveKey}
        />

        {/* Main content area */}
        <main className="flex-1 md:ml-[300px]">
          <Page activeKey={activeKey} />
        </main>
      </div>

      {/* Mobile close button inside drawer header area (optional quick close affordance) */}
      {mobileOpen && (
        <button
          type="button"
          className="fixed top-3 right-3 z-[60] md:hidden inline-flex h-11 w-11 items-center justify-center rounded-xl bg-white text-slate-700 shadow-soft ring-1 ring-slate-200"
          onClick={() => setMobileOpen(false)}
          aria-label="Close menu"
        >
          <FiX />
        </button>
      )}
    </div>
  );
}

createRoot(document.getElementById("root")).render(<App />);


