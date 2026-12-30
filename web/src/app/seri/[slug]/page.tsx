import type { Metadata } from "next";
import { Listing } from "@/components/Listing";

export const metadata: Metadata = { title: "Seri" };

export default async function SeriesPage({ params, searchParams }: PageProps<"/seri/[slug]">) {
  const { slug } = await params;
  const { page } = await searchParams;
  return <Listing title={`Seri: ${slug.replaceAll("-", " ")}`} path={`/seri/${slug}`} page={page as string} filter={{ series: slug }} />;
}
