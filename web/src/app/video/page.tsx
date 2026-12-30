import type { Metadata } from "next";
import { Listing } from "@/components/Listing";

export const metadata: Metadata = { title: "Video cosplay" };

export default async function VideoPage({ searchParams }: PageProps<"/video">) {
  const { page } = await searchParams;
  return <Listing title="Video cosplay" path="/video" page={page as string} filter={{ video: "1" }} />;
}
