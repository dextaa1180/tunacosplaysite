"use client";

import { useState } from "react";
import Lightbox from "yet-another-react-lightbox";
import Zoom from "yet-another-react-lightbox/plugins/zoom";
import "yet-another-react-lightbox/styles.css";
import { Img } from "./Img";
import type { Media } from "@/lib/api";

const PAGE = 12;
const isFile = (url: string) => url.startsWith("/storage/") || /\.(mp4|webm)(\?|$)/i.test(url);

export function Videos({ media }: { media: Media[] }) {
  return (
    <div className="grid gap-3">
      {media.map((item) =>
        isFile(item.url) ? (
          <video key={item.id} src={item.url} poster={item.poster ?? undefined} aria-label={item.alt} controls preload="metadata"
            className="max-h-[80vh] w-full rounded-md bg-black" />
        ) : (
          <iframe key={item.id} src={item.url} title={item.alt} loading="lazy" allowFullScreen
            sandbox="allow-scripts allow-same-origin allow-presentation" className="aspect-video w-full rounded-md bg-black" />
        ),
      )}
    </div>
  );
}

export function Photos({ media }: { media: Media[] }) {
  const [index, setIndex] = useState(-1);
  const [visible, setVisible] = useState(PAGE);

  return (
    <>
      <ul className="grid grid-cols-3 gap-2 sm:grid-cols-4">
        {media.slice(0, visible).map((item, i) => (
          <li key={item.id}>
            <button type="button" onClick={() => setIndex(i)} aria-label={`Buka foto ${i + 1}`}
              className="block aspect-[2/3] w-full overflow-hidden rounded-md bg-raised">
              <Img src={item.url} alt={item.alt} className="h-full w-full object-cover" />
            </button>
          </li>
        ))}
      </ul>
      {visible < media.length && (
        <button type="button" className="pill mt-3 w-full" onClick={() => setVisible(visible + PAGE)}>
          Tampilkan lebih banyak ({visible}/{media.length})
        </button>
      )}
      <Lightbox open={index >= 0} index={Math.max(index, 0)} close={() => setIndex(-1)}
        slides={media.map((item) => ({ src: item.url, alt: item.alt }))} plugins={[Zoom]} />
    </>
  );
}
