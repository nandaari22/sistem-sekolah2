import React, { useEffect, useRef } from 'react';
import katex from 'katex';
import 'katex/dist/katex.min.css';
import { MathText, hasMathFormula } from '../../components/cbt/MathText';
import type { Cbt2Database, MasterGuru } from '../types/cbt2';

export interface WaliKelasOption {
  guru: MasterGuru;
  kelasNames: string[];
  label: string;
}

const MATH_TOKEN_GLOBAL_RE =
  /(\$\$[\s\S]+?\$\$|\\\[[\s\S]+?\\\]|\\\([\s\S]+?\\\)|\$(?!\s)(?:\\.|[^$\\\n])+(?<!\s)\$)/g;

/**
 * Renders text or HTML content containing LaTeX math expressions ($...$, $$...$$, \(...\), \[...\])
 * using KaTeX while preserving inline HTML tags (such as <img>, <strong>, <p>, <br>).
 */
export const MathRichContent: React.FC<{
  content?: string;
  className?: string;
}> = ({ content, className = '' }) => {
  const raw = String(content || '');
  const containerRef = useRef<HTMLDivElement>(null);
  const containsHtml = /<[a-z][\s\S]*>/i.test(raw);
  const containsMath = hasMathFormula(raw);

  useEffect(() => {
    const el = containerRef.current;
    if (!el || !containsHtml) return;
    el.innerHTML = raw;
    if (!containsMath) return;

    const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
    const textNodes: Text[] = [];
    let node = walker.nextNode();
    while (node) {
      if (node.nodeType === Node.TEXT_NODE && node.nodeValue && hasMathFormula(node.nodeValue)) {
        const parentTag = node.parentElement?.tagName;
        if (parentTag !== 'SCRIPT' && parentTag !== 'STYLE' && parentTag !== 'CODE') {
          textNodes.push(node as Text);
        }
      }
      node = walker.nextNode();
    }

    for (const tNode of textNodes) {
      const txt = tNode.nodeValue || '';
      MATH_TOKEN_GLOBAL_RE.lastIndex = 0;
      const frag = document.createDocumentFragment();
      let lastIdx = 0;
      let match: RegExpExecArray | null;
      let replaced = false;

      while ((match = MATH_TOKEN_GLOBAL_RE.exec(txt)) !== null) {
        const start = match.index;
        const token = match[0];

        if (token.startsWith('$') && !token.startsWith('$$')) {
          const inner = token.slice(1, -1);
          if (
            /^\d+([.,]\d+)?$/.test(inner.trim()) &&
            txt.slice(start + token.length, start + token.length + 1) === ' '
          ) {
            continue;
          }
        }

        if (start > lastIdx) {
          frag.appendChild(document.createTextNode(txt.slice(lastIdx, start)));
        }

        let latex = '';
        let displayMode = false;
        if (token.startsWith('$$') && token.endsWith('$$')) {
          latex = token.slice(2, -2).trim();
          displayMode = true;
        } else if (token.startsWith('\\[') && token.endsWith('\\]')) {
          latex = token.slice(2, -2).trim();
          displayMode = true;
        } else if (token.startsWith('\\(') && token.endsWith('\\)')) {
          latex = token.slice(2, -2).trim();
        } else {
          latex = token.slice(1, -1).trim();
        }

        const holder = document.createElement(displayMode ? 'div' : 'span');
        holder.className = displayMode
          ? 'my-2 overflow-x-auto text-center py-1'
          : 'inline-block align-middle';
        try {
          holder.innerHTML = katex.renderToString(latex, {
            displayMode,
            throwOnError: false,
            strict: false,
            trust: false,
            output: 'html',
          });
          replaced = true;
        } catch {
          holder.textContent = token;
        }
        frag.appendChild(holder);
        lastIdx = start + token.length;
      }

      if (replaced) {
        if (lastIdx < txt.length) {
          frag.appendChild(document.createTextNode(txt.slice(lastIdx)));
        }
        tNode.parentNode?.replaceChild(frag, tNode);
      }
    }
  }, [raw, containsHtml, containsMath]);

  if (!raw) return null;
  if (!containsHtml) {
    return <MathText text={raw} className={`whitespace-pre-line ${className}`} />;
  }
  return <div ref={containerRef} className={className} />;
};

/**
 * Returns only teachers who are designated as Wali Kelas (homeroom teacher),
 * drawn from master_kelas.guru_id, jabatan_guru (id_jabatan === 4),
 * or master_guru.tgs_tambahan mentioning "Wali Kelas".
 */
export function getWaliKelasOptions(db: Cbt2Database): WaliKelasOption[] {
  const activeTpId = db.master_tp.find((t) => t.active === 1)?.id_tp;
  const kelasByGuru = new Map<number, Set<string>>();
  const waliIds = new Set<number>();

  const addKelasForGuru = (guruId: number, kelasName?: string) => {
    if (!guruId) return;
    waliIds.add(guruId);
    if (kelasName) {
      let set = kelasByGuru.get(guruId);
      if (!set) {
        set = new Set<string>();
        kelasByGuru.set(guruId, set);
      }
      set.add(kelasName);
    }
  };

  for (const k of db.master_kelas || []) {
    if (k.guru_id) {
      addKelasForGuru(Number(k.guru_id), k.nama_kelas);
    }
  }

  for (const j of db.jabatan_guru || []) {
    if (Number(j.id_jabatan) === 4) {
      if (activeTpId && j.id_tp && Number(j.id_tp) !== Number(activeTpId)) {
        continue;
      }
      const kObj = db.master_kelas.find((k) => Number(k.id_kelas) === Number(j.id_kelas));
      addKelasForGuru(Number(j.id_guru), kObj?.nama_kelas);
    }
  }

  // Fallback check on all TP jabatan_guru if active TP produced none
  if (waliIds.size === 0) {
    for (const j of db.jabatan_guru || []) {
      if (Number(j.id_jabatan) === 4) {
        const kObj = db.master_kelas.find((k) => Number(k.id_kelas) === Number(j.id_kelas));
        addKelasForGuru(Number(j.id_guru), kObj?.nama_kelas);
      }
    }
  }

  for (const g of db.master_guru || []) {
    if (String(g.tgs_tambahan || '').toLowerCase().includes('wali kelas')) {
      waliIds.add(Number(g.id_guru));
    }
  }

  const options: WaliKelasOption[] = [];
  for (const g of db.master_guru || []) {
    if (!waliIds.has(Number(g.id_guru))) continue;
    const kelasNames = Array.from(kelasByGuru.get(Number(g.id_guru)) || []);
    options.push({
      guru: g,
      kelasNames,
      label: kelasNames.length > 0 ? `${g.nama_guru} (Wali ${kelasNames.join(', ')})` : g.nama_guru,
    });
  }
  return options;
}
