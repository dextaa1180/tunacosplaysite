import type { Metadata } from "next";
import Link from "next/link";
import { Img } from "@/components/Img";
import { getCosplayers } from "@/lib/api";

export const metadata: Metadata = { title: "Cosplayer" };

export default async function Cosplayers() {
  const people = await getCosplayers();
  return (
    <section className="panel">
      <h1 className="panel-title">Cosplayer terbaik</h1>
      {people.length === 0 && <p className="py-6 text-center text-muted">Belum ada cosplayer.</p>}
      <ul className="grid gap-3 sm:grid-cols-2">
        {people.map((person, index) => (
          <li key={person.slug}>
            <Link href={`/cosplayer/${person.slug}`} className="flex items-center gap-3 rounded-md border border-line p-2 hover:border-blue">
              <span className="w-6 shrink-0 text-center font-bold text-sky">{index + 1}</span>
              <Img src={person.avatar} alt="" className="size-14 shrink-0 rounded-full object-cover" />
              <span className="min-w-0">
                <span className="block truncate font-bold">{person.name}</span>
                <span className="block text-xs text-muted">{person.posts} set, {person.photos} foto, {person.videos} video</span>
                <span className="block text-xs text-muted">{person.views.toLocaleString("id-ID")} dilihat</span>
              </span>
            </Link>
          </li>
        ))}
      </ul>
    </section>
  );
}
