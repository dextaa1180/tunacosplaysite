import type { Metadata } from "next";
import Link from "next/link";
import { PostGrid } from "@/components/PostGrid";
import { RankingList, RankingTabs } from "@/components/Ranking";
import { getCategories, getRankings, listPosts } from "@/lib/api";

export const metadata: Metadata = { title: "Jelajah kategori" };

export default async function Explore({ searchParams }: PageProps<"/kategori">) {
  const { hari } = await searchParams;
  const days = [1, 3, 7].includes(Number(hari)) ? Number(hari) : 1;
  const [categories, ranking] = await Promise.all([getCategories(), getRankings(days)]);
  const sections = await Promise.all(
    categories.filter((category) => category.count > 0).map(async (category) => ({
      category,
      posts: (await listPosts({ category: category.slug, per_page: 4 })).data,
    })),
  );

  return (
    <>
      <section className="panel">
        <h1 className="panel-title">Jelajah kategori</h1>
        {categories.length === 0 && <p className="py-6 text-center text-muted">Belum ada kategori.</p>}
        <ul className="grid gap-3 sm:grid-cols-2">
          {categories.map((category) => (
            <li key={category.slug}>
              <Link href={`/kategori/${category.slug}`} className="flex justify-between rounded-md bg-raised p-3 font-bold hover:ring-1 hover:ring-blue">
                {category.name} <span className="font-semibold text-muted">{category.count} set</span>
              </Link>
            </li>
          ))}
        </ul>
      </section>
      {sections.map(({ category, posts }) => (
        <section key={category.slug} className="panel">
          <h2 className="panel-title flex items-end justify-between">
            {category.name}
            <Link href={`/kategori/${category.slug}`} className="text-sm text-sky">Lihat semua</Link>
          </h2>
          <PostGrid posts={posts} />
        </section>
      ))}
      <section className="panel">
        <h2 className="mb-3 text-lg font-bold">Paling banyak dilihat</h2>
        <RankingTabs days={days} path="/kategori" />
        <RankingList posts={ranking.slice(0, 6)} />
      </section>
    </>
  );
}
