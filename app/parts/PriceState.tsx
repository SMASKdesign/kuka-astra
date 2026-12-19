'use client';

import { createContext, useContext, useState } from 'react';
import type { MetalId, PriceType } from '@/content/prices';

type State = {
  type: PriceType;
  setType: (t: PriceType) => void;
  metal: MetalId;
  setMetal: (m: MetalId) => void;
  grade: string;
  setGrade: (g: string) => void;
};

const Ctx = createContext<State | null>(null);

/** トップの「式」と「本日の買取参考価格」で、価格の種類・金属・品位を共有する */
export function PriceState({ children, initialType = 'business' }: { children: React.ReactNode; initialType?: PriceType }) {
  const [type, setType] = useState<PriceType>(initialType);
  const [metal, setMetal] = useState<MetalId>('gold');
  const [grade, setGrade] = useState('K18');
  return <Ctx.Provider value={{ type, setType, metal, setMetal, grade, setGrade }}>{children}</Ctx.Provider>;
}

export function usePrice() {
  const v = useContext(Ctx);
  if (!v) throw new Error('PriceState の中で使う');
  return v;
}
