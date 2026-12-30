"use client";

import { useEffect, useState } from "react";
import { Bookmark, BookmarkCheck, Copy, Download } from "lucide-react";
import { readShelf, useShelf, writeShelf, type Saved } from "@/lib/library";

function track(slug: string, body: { type: "view" | "download"; provider?: string }) {
  fetch(`/api/v1/posts/${encodeURIComponent(slug)}/events`, {
    method: "POST",
    headers: { "Content-Type": "application/json", Accept: "application/json" },
    body: JSON.stringify(body),
    keepalive: true,
  }).catch(() => {});
}

export function BookmarkButton({ item }: { item: Saved }) {
  const saved = useShelf("bookmark").some((entry) => entry.slug === item.slug);

  // Membuka halaman dihitung sebagai satu kunjungan dan masuk riwayat.
  useEffect(() => {
    track(item.slug, { type: "view" });
    writeShelf("riwayat", [item, ...readShelf("riwayat").filter((entry) => entry.slug !== item.slug)]);
  }, [item]);

  const toggle = () => {
    const others = readShelf("bookmark").filter((entry) => entry.slug !== item.slug);
    writeShelf("bookmark", saved ? others : [item, ...others]);
  };

  return (
    <button type="button" className="button" onClick={toggle} aria-pressed={saved}>
      {saved ? <BookmarkCheck size={18} aria-hidden /> : <Bookmark size={18} aria-hidden />}
      {saved ? "Tersimpan" : "Simpan"}
    </button>
  );
}

const PROVIDERS: Record<string, string> = { mediafire: "MediaFire", telegram: "Telegram", terabox: "TeraBox", gofile: "Gofile" };

export function Downloads({ slug, links, password }: { slug: string; links: { provider: string; url: string }[]; password: string | null }) {
  const [copied, setCopied] = useState(false);

  if (!links.length) return <p className="text-sm text-muted">Tautan unduhan belum tersedia.</p>;

  const copy = async () => {
    try {
      await navigator.clipboard.writeText(password ?? "");
      setCopied(true);
    } catch {
      setCopied(false);
    }
  };

  return (
    <>
      <div className="flex flex-wrap gap-2">
        {links.map((link) => (
          <a key={link.provider} href={link.url} target="_blank" rel="noopener noreferrer nofollow" className="button"
            onClick={() => track(slug, { type: "download", provider: link.provider })}>
            <Download size={18} aria-hidden /> Unduh via {PROVIDERS[link.provider] ?? link.provider}
          </a>
        ))}
      </div>
      {password && (
        <p className="mt-3 flex flex-wrap items-center gap-2 text-sm">
          Password arsip: <code className="rounded bg-raised px-2 py-1">{password}</code>
          <button type="button" className="pill inline-flex items-center gap-1.5" onClick={copy}>
            <Copy size={14} aria-hidden /> {copied ? "Tersalin" : "Salin"}
          </button>
        </p>
      )}
    </>
  );
}
