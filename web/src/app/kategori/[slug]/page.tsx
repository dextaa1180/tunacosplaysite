import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Listing } from "@/components/Listing";
import { getCategories } from "@/lib/api";

const find = async (slug: string) => (await getCategories()).find((category) => category.slug === slug) ?? notFound();

export async function generateMetadata({ params }: PageProps<"/kategori/[slug]">): Promise<Metadata> {
  return { title: (await find((await params).slug)).name };
}

export default async function CategoryPage({ params, searchParams }: PageProps<"/kategori/[slug]">) {
  const category = await find((await params).slug);
  const { page } = await searchParams;
  return <Listing title={category.name} path={`/kategori/${category.slug}`} page={page as string} filter={{ category: category.slug }} />;
}
