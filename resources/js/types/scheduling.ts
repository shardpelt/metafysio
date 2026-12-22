import type { TranslatedText } from './content';

export type Service = {
    id: string;
    name: TranslatedText;
    description: TranslatedText;
    minutes: number;
    price: string | null;
    is_published: boolean;
};
