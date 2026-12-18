import { useQuery } from "@tanstack/react-query";
import { statApi } from "api";
import { AnneeFilter, DashBoardWrapper, ExportButton } from "../../common";
import { EffectifScoutGenreList } from "./EffectifScoutGenreList";
import { useState } from "react";
import { downloadCsv } from "utils/csv";

type EffectifScoutGenreProps = {
  organisationId?: string;
};

export const EffectifScoutGenre = ({ organisationId }: EffectifScoutGenreProps) => {
  const [annee, setAnnee] = useState(new Date().getFullYear());

  const query = useQuery({
    queryKey: ["dash_scouts_genres", organisationId || "national", annee],
    networkMode: "offlineFirst",
    queryFn: async () => {
      if (organisationId) {
        return await statApi.organisationsScoped.genre(organisationId, { annee });
      }
      return await statApi.personnes.byGenre({ annee });
    },
  });

  if (query.isLoading) {
    return <span>Chargement ...</span>;
  }

  if (query.isError) {
    return <p className="text-danger">Impossible de charger les effectifs par genre.</p>;
  }

  if (!query.data?.data) {
    return <p className="text-muted">Aucun effectif par genre disponible.</p>;
  }

  const exportCsv = () => {
    const columns = query.data.headers.flatMap((header, index) => {
      if (index === 0) {
        return [{ key: header.code, label: header.nom }];
      }
      return [
        {
          key: `${header.code}_homme`,
          label: `${header.nom} - Homme`,
          getValue: (row: Record<string, any>) => row[header.code]?.homme ?? 0,
        },
        {
          key: `${header.code}_femme`,
          label: `${header.nom} - Femme`,
          getValue: (row: Record<string, any>) => row[header.code]?.femme ?? 0,
        },
      ];
    });

    downloadCsv(`effectifs-genre-${annee}`, columns, query.data.data);
  };

  return (
    <DashBoardWrapper defaultActiveKey="liste">
      <div className="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h4 className="fs-5 fw-regular mb-1">Effectif des scouts par genre</h4>
          <AnneeFilter value={annee} onChange={setAnnee} />
        </div>
        <ExportButton onClick={exportCsv} />
      </div>
      <EffectifScoutGenreList
        colonneNames={query.data?.headers}
        etatCotisationNames={query.data?.headers_2}
        data={query.data?.data}
      />
    </DashBoardWrapper>
  );
};
