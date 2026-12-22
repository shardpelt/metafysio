/** Language code => text. A language without a text is missing. */
export type TranslatedText = Record<string, string | undefined>;

export type Service = {
    id: string;
    name: TranslatedText;
    description: TranslatedText;
    minutes: number;
    price: string | null;
    is_published: boolean;
};
