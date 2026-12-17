import { ScoutCotisation } from "./scouts";
import { useQuery } from "@tanstack/react-query";
import { statApi } from "api/stats";
import { CotisationAdulte } from "./adulte";
import { Col, Row } from "react-bootstrap";
import { useState } from "react";
import { AnneeFilter } from "../common";

const CotisationDashbord = () => {
  const [annee, setAnnee] = useState(new Date().getFullYear());

  const query = useQuery({
    queryKey: ["stats_cotisations", annee],
    queryFn: async () => await statApi.personnes.statCotisation({ annee }),
  });

  if (query.isLoading) {
    return <p className="text-muted">Chargement des cotisations...</p>;
  }

  if (query.isError) {
    return <p className="text-danger">Impossible de charger les cotisations.</p>;
  }

  if (!query.data) {
    return <p className="text-muted">Aucune donnée de cotisation.</p>;
  }

  return (
    <>
      <div className="mb-3">
        <AnneeFilter value={annee} onChange={setAnnee} />
      </div>
      <Row>
        <Col xs={12} sm={6}>
          <CotisationAdulte data={query.data.adultes.data} header={query.data.adultes.header} annee={annee} />
        </Col>
      </Row>
      <ScoutCotisation
        data={query.data.scouts.data}
        headers={query.data.scouts.headers}
        headers_2={query.data.scouts.headers_2}
        annee={annee}
      />
    </>
  );
};

export default CotisationDashbord;
