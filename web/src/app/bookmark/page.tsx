import type { Metadata } from "next";
import { LibraryList } from "@/components/Library";

export const metadata: Metadata = { title: "Bookmark", robots: { index: false } };

export default function Page() {
  return <LibraryList shelf="bookmark" title="Bookmark" empty="Belum ada bookmark. Buka satu set, lalu tekan Simpan." />;
}
