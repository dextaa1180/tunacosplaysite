import type { Metadata } from "next";
import { Listing } from "@/components/Listing";

export const metadata: Metadata = { title: "Tag" };

export default async function TagPage({ params, searchParams }: PageProps<"/tag/[tag]">) {
  const tag = decodeURIComponent((await params).tag);
  const { page } = await searchParams;
  return <Listing title={`Tag: ${tag}`} path={`/tag/${encodeURIComponent(tag)}`} page={page as string} filter={{ tag }} />;
}
