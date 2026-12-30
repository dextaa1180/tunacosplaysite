import type { Metadata } from "next";
import { Listing } from "@/components/Listing";

export const metadata: Metadata = { title: "Set populer" };

export default async function Popular({ searchParams }: PageProps<"/populer">) {
  const { page } = await searchParams;
  return <Listing title="Paling banyak dilihat" path="/populer" page={page as string} filter={{ sort: "popular" }} />;
}
