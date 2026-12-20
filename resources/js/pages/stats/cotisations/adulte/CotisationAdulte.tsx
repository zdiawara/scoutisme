import { DashBoardWrapper, ExportButton } from "../../common";
import { FC } from "react";
import { ListAdulteCotisation } from "./ListAdulteCotisation";
import { downloadCsv } from "utils/csv";

export type CotisationAdulteDataItem = {
  nom: string;
  code: string;
  unite: number;
  groupe: number;
  region: number;
  national: number;
};

export type CotisationAdulteHeader = {
  nom: string;
  code: string;
  unite: string;
  groupe: string;
  region: string;
  national: string;
};

type CotisationAdulteProps = {
  data: CotisationAdulteDataItem[];
  header: CotisationAdulteHeader;
  annee?: number;
};

export const CotisationAdulte: FC<CotisationAdulteProps> = ({ data, header, annee }) => {
  return (
    <DashBoardWrapper defaultActiveKey="liste">
      <ExportButton
        className="float-end"
        onClick={() =>
          downloadCsv(
            `cotisations-adultes${annee ? `-${annee}` : ""}`,
            [
              { key: "nom", label: header.nom },
              { key: "unite", label: header.unite },
              { key: "groupe", label: header.groupe },
              { key: "region", label: header.region },
              { key: "national", label: header.national },
            ],
            data
          )
        }
      />
      <h4 className="fs-5 fw-regular mt-1 mb-3">
        Cotisation des adultes
        {annee ? ` (${annee})` : ""}
      </h4>
      <ListAdulteCotisation data={data} header={header} />
    </DashBoardWrapper>
  );
};
