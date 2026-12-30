import type { Metadata } from "next";
import { redirect } from "next/navigation";
import { Listing } from "@/components/Listing";

export const metadata: Metadata = { title: "Pencarian", robots: { index: false } };

export default async function Search({ searchParams }: PageProps<"/cari">) {
  const { q, page } = await searchParams;
  const term = typeof q === "string" ? q.trim().slice(0, 100) : "";
  if (!term) redirect("/terbaru");
  return <Listing title={`Hasil untuk "${term}"`} path="/cari" page={page as string} filter={{ q: term }} query={{ q: term }} />;
}
