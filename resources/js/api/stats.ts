import { requestParams } from "utils/functions";
import { StatOrgaNature } from "types/stats.type";
import { requestGet } from "./request";

const base = "stats";

type StatScout = {
  data: Array<Record<string, any>>;
  headers: Array<{ nom: string; code: string }>;
  headers_2: Array<{ nom: string; code: string }>;
  annee?: number;
};

type AdulteScout = {
  data: Array<{
    nom: string;
    code: string;
    unite: number;
    groupe: number;
    region: number;
    national: number;
  }>;
  header: { nom: string; code: string; unite: string; groupe: string; region: string; national: string };
};

type StatsParams = {
  annee?: number | string;
};

export const statApi = {
  organisations: {
    byRegion: () => requestGet<{ data: any }>(`${base}/organisations/regions`),
    countAll: () => requestGet<{ data: StatOrgaNature[] }>(`${base}/organisations`),
    enfants: (organisationId: string) =>
      requestGet<{
        data: Array<{ code: string; nombre: number }>;
        organisation: { id: string; nom: string; nature: string };
      }>(`${base}/organisations/${organisationId}/enfants`),
  },

  personnes: {
    effectifGeneral: () =>
      requestGet<{
        adultes: number;
        total: number;
      }>(`${base}/effectifs/general`),

    byRegion: () =>
      requestGet<{
        data: Array<Record<string, any>>;
        headers: Array<{ nom: string; code: string }>;
      }>(`${base}/scouts/regions`),

    byGenre: (params?: StatsParams) =>
      requestGet<{
        data: Array<Record<string, any>>;
        headers: Array<{ nom: string; code: string }>;
        headers_2: Array<{ nom: string; code: string }>;
        annee?: number;
      }>(`${base}/scouts/genres${requestParams(params)}`),

    statCotisation: (params?: StatsParams) =>
      requestGet<{
        scouts: StatScout;
        adultes: AdulteScout;
        annee?: number;
      }>(`${base}/cotisations${requestParams(params)}`),
  },

  unites: {
    effectif: (uniteId: string) =>
      requestGet<
        Array<{
          nom: string;
          code: string;
          total: string;
        }>
      >(`${base}/effectifs/unites/${uniteId}`),

    cotisation: (uniteId: string, params?: StatsParams) =>
      requestGet<
        Array<{
          nom: string;
          code: string;
          total: string;
        }>
      >(`${base}/cotisations/unites/${uniteId}${requestParams(params)}`),
  },

  organisationsScoped: {
    effectif: (organisationId: string) =>
      requestGet<{
        data: Array<Record<string, any>>;
        headers: Array<{ nom: string; code: string }>;
      }>(`${base}/effectifs/organisations/${organisationId}`),

    cotisation: (organisationId: string, params?: StatsParams) =>
      requestGet<StatScout>(`${base}/cotisations/organisations/${organisationId}${requestParams(params)}`),

    genre: (organisationId: string, params?: StatsParams) =>
      requestGet<{
        data: Array<Record<string, any>>;
        headers: Array<{ nom: string; code: string }>;
        headers_2: Array<{ nom: string; code: string }>;
        annee?: number;
      }>(`${base}/genres/organisations/${organisationId}${requestParams(params)}`),
  },
};
