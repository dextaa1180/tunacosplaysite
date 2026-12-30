"use client";

// Bookmark dan riwayat disimpan di browser pengunjung, tanpa akun.
import { useSyncExternalStore } from "react";

export type Saved = { slug: string; title: string; cosplayer: string; thumbnail: string | null };
export type Shelf = "bookmark" | "riwayat";

const EMPTY: Saved[] = [];
const cache = new Map<Shelf, { raw: string; items: Saved[] }>();
const listeners = new Set<() => void>();

export function readShelf(shelf: Shelf): Saved[] {
  try {
    const raw = localStorage.getItem(`tuna:${shelf}`) ?? "[]";
    const hit = cache.get(shelf);
    if (hit?.raw === raw) return hit.items;
    const parsed: unknown = JSON.parse(raw);
    const items = Array.isArray(parsed) ? (parsed as Saved[]) : EMPTY;
    cache.set(shelf, { raw, items });
    return items;
  } catch {
    return EMPTY;
  }
}

export function writeShelf(shelf: Shelf, items: Saved[]) {
  try {
    localStorage.setItem(`tuna:${shelf}`, JSON.stringify(items.slice(0, 60)));
  } catch {
    // Penyimpanan browser penuh atau dimatikan.
  }
  listeners.forEach((listener) => listener());
}

function subscribe(listener: () => void) {
  listeners.add(listener);
  window.addEventListener("storage", listener);
  return () => {
    listeners.delete(listener);
    window.removeEventListener("storage", listener);
  };
}

export function useShelf(shelf: Shelf) {
  return useSyncExternalStore(subscribe, () => readShelf(shelf), () => EMPTY);
}
