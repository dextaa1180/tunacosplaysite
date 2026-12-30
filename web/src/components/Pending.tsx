"use client";

import { LoaderCircle } from "lucide-react";
import { useLinkStatus } from "next/link";

/** Penanda "sedang memuat" di dalam sebuah Link. */
export function Pending({ className = "" }: { className?: string }) {
  const { pending } = useLinkStatus();
  return pending ? <LoaderCircle role="status" aria-label="Memuat" size={16} className={`animate-spin ${className}`} /> : null;
}
