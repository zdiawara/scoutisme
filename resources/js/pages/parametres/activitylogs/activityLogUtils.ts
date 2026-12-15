export const formatActivityDescription = (description: string): string =>
  description
    .replace(/^Type d'organisation/, "Type de structure/organe")
    .replace(/^Organisation\b/, "Structure/Organe");
