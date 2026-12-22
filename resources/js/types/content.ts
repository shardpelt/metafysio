/** Language code => text. A language without a text is missing. */
export type TranslatedText = Record<string, string | undefined>;

/** A loose text of the site, from config/texts.php. */
export type SiteText = {
    name: string;
    label: string;
    max: number;
    multiline: boolean;
    /** One field instead of one per language: these are the same in all of them. */
    format: 'phone' | 'email' | null;
    /** What visitors see now. */
    value: TranslatedText;
};
