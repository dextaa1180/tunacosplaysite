import type { Metadata } from "next";
import { Listing } from "@/components/Listing";

export const metadata: Metadata = { title: "Set terbaru" };

export default async function Latest({ searchParams }: PageProps<"/terbaru">) {
  const { page } = await searchParams;
  return <Listing title="Set terbaru" path="/terbaru" page={page as string} filter={{}} />;
}
