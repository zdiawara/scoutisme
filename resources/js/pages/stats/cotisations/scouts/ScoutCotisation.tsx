import { DashBoardWrapper, ExportButton } from "../../common";
import { ScoutCotisationList } from "./ScoutCotisationList";
import { FC } from "react";
import { downloadCsv } from "utils/csv";

type ScoutCotisationProps = {
  data: Array<Record<string, any>>;
  headers: Array<{ nom: string; code: string }>;
  headers_2: Array<{ nom: string; code: string }>;
  annee?: number;
  title?: string;
};

export const ScoutCotisation: FC<ScoutCotisationProps> = ({
  data,
  headers,
  headers_2,
  annee,
  title = "Cotisation des scouts",
}) => {
  const exportCsv = () => {
    const columns = headers.flatMap((header, index) => {
      if (index === 0) {
        return [{ key: header.code, label: header.nom }];
      }
      return [
        {
          key: `${header.code}_a_jour`,
          label: `${header.nom} - À jour`,
          getValue: (row: Record<string, any>) => row[header.code]?.cotisation_a_jour ?? 0,
        },
        {
          key: `${header.code}_non_a_jour`,
          label: `${header.nom} - Non à jour`,
          getValue: (row: Record<string, any>) => row[header.code]?.cotisation_non_a_jour ?? 0,
        },
      ];
    });

    downloadCsv(`cotisations-scouts${annee ? `-${annee}` : ""}`, columns, data);
  };

  return (
    <DashBoardWrapper defaultActiveKey="liste">
      <ExportButton className="float-end" onClick={exportCsv} />
      <h4 className="fs-5 fw-regular mt-1 mb-3">
        {title}
        {annee ? ` (${annee})` : ""}
      </h4>
      {data?.length ? (
        <ScoutCotisationList colonneNames={headers} etatCotisationNames={headers_2} data={data} />
      ) : (
        <p className="text-muted">Aucune cotisation scout à afficher.</p>
      )}
    </DashBoardWrapper>
  );
};
