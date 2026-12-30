"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { Bookmark, History, House, Users } from "lucide-react";
import { Pending } from "./Pending";

const PILLS = [
  ["/", "Beranda"],
  ["/terbaru", "Terbaru"],
  ["/peringkat", "Peringkat"],
  ["/populer", "Populer"],
  ["/video", "Video"],
  ["/cosplayer", "Cosplayer"],
  ["/kategori", "Kategori"],
];

const BOTTOM = [
  { href: "/", label: "Beranda", icon: House },
  { href: "/bookmark", label: "Bookmark", icon: Bookmark },
  { href: "/riwayat", label: "Riwayat", icon: History },
  { href: "/cosplayer", label: "Cosplayer", icon: Users },
];

const isActive = (path: string, href: string) => (href === "/" ? path === "/" : path.startsWith(href));

export function NavPills() {
  const path = usePathname();
  return (
    <nav aria-label="Menu utama" className="flex gap-2 overflow-x-auto py-2.5">
      {PILLS.map(([href, label]) => (
        <Link key={href} href={href} aria-current={isActive(path, href) ? "page" : undefined}
          className={`pill inline-flex items-center gap-1.5 ${isActive(path, href) ? "pill-active" : ""}`}>
          {label}
          <Pending />
        </Link>
      ))}
    </nav>
  );
}

export function BottomNav() {
  const path = usePathname();
  return (
    <nav aria-label="Pintasan" className="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-panel pb-[env(safe-area-inset-bottom)]">
      <div className="mx-auto grid max-w-3xl grid-cols-4">
        {BOTTOM.map(({ href, label, icon: Icon }) => (
          <Link key={href} href={href} aria-current={isActive(path, href) ? "page" : undefined}
            className={`flex flex-col items-center gap-0.5 py-2 text-xs font-semibold ${isActive(path, href) ? "text-sky" : "text-muted"}`}>
            <Icon size={20} aria-hidden />
            <span className="flex items-center gap-1">{label}<Pending /></span>
          </Link>
        ))}
      </div>
    </nav>
  );
}
