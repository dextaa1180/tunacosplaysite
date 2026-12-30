"use client";

import Link from "next/link";
import { Img } from "./Img";
import { useShelf, writeShelf, type Shelf } from "@/lib/library";

export function LibraryList({ shelf, title, empty }: { shelf: Shelf; title: string; empty: string }) {
  const items = useShelf(shelf);

  return (
    <section className="panel">
      <h1 className="panel-title">{title}</h1>
      {items.length === 0 ? (
        <p className="py-6 text-center text-muted">{empty}</p>
      ) : (
        <>
          <ul className="grid grid-cols-2 gap-3 sm:grid-cols-4">
            {items.map((item) => (
              <li key={item.slug}>
                <Link href={`/post/${item.slug}`} className="group block">
                  <Img src={item.thumbnail} alt="" className="aspect-[2/3] w-full rounded-md object-cover" />
                  <h2 className="mt-2 line-clamp-2 text-sm font-semibold group-hover:text-sky">{item.title}</h2>
                  <p className="truncate text-xs text-muted">{item.cosplayer}</p>
                </Link>
              </li>
            ))}
          </ul>
          <button type="button" className="pill mt-4" onClick={() => writeShelf(shelf, [])}>
            Kosongkan {title.toLowerCase()}
          </button>
        </>
      )}
    </section>
  );
}

/** Kotak "Lanjut lihat" di beranda. */
export function Resume() {
  const history = useShelf("riwayat");
  const bookmarks = useShelf("bookmark");

  return (
    <section className="panel">
      <h2 className="mb-2 text-lg font-bold">Lanjut lihat</h2>
      <p className="mb-3 text-sm text-muted">
        {history[0] ? (
          <>Terakhir dibuka: <Link className="font-semibold text-sky" href={`/post/${history[0].slug}`}>{history[0].title}</Link></>
        ) : "Riwayat kamu masih kosong."}
      </p>
      <div className="grid gap-3 sm:grid-cols-2">
        <Link href="/riwayat" className="rounded-md bg-raised p-3 hover:ring-1 hover:ring-blue">
          <span className="font-bold text-sky">Riwayat ({history.length})</span>
          <span className="block text-sm text-muted">Set yang terakhir kamu buka.</span>
        </Link>
        <Link href="/bookmark" className="rounded-md bg-raised p-3 hover:ring-1 hover:ring-blue">
          <span className="font-bold text-sky">Bookmark ({bookmarks.length})</span>
          <span className="block text-sm text-muted">Set yang kamu simpan.</span>
        </Link>
      </div>
    </section>
  );
}
