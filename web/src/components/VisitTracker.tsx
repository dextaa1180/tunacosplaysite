"use client";

import { usePathname } from "next/navigation";
import { useEffect } from "react";

function visitorId(): string | undefined {
  try {
    let id = localStorage.getItem("tuna:pengunjung");
    if (!id) {
      // randomUUID hanya ada di https dan localhost.
      id = crypto.randomUUID?.() ?? `${Date.now()}-${Math.random().toString(36).slice(2)}`;
      localStorage.setItem("tuna:pengunjung", id);
    }
    return id;
  } catch {
    return undefined;
  }
}

export function VisitTracker() {
  const path = usePathname();

  useEffect(() => {
    fetch("/api/v1/visits", {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      body: JSON.stringify({ path, visitorId: visitorId(), referrer: document.referrer || undefined }),
      keepalive: true,
    }).catch(() => {});
  }, [path]);

  return null;
}
