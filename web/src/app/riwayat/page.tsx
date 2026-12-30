import type { Metadata } from "next";
import { LibraryList } from "@/components/Library";

export const metadata: Metadata = { title: "Riwayat", robots: { index: false } };

export default function Page() {
  return <LibraryList shelf="riwayat" title="Riwayat" empty="Riwayat masih kosong. Set yang kamu buka akan muncul di sini." />;
}
