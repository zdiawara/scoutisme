import { Card, Col, Row } from "react-bootstrap";
import { FC, useState } from "react";
import Chart from "react-apexcharts";
import { useQuery } from "@tanstack/react-query";
import { statApi } from "api/stats";
import { LoaderSpinner } from "components/loader";
import { AnneeFilter, ExportButton } from "../../common";
import { downloadCsv } from "utils/csv";

type Props = {
  uniteId: string;
};

const options: ApexCharts.ApexOptions = {
  chart: {
    width: 380,
    type: "pie",
  },
  colors: ["#1d8f1dff", "#bb0a0aff"],
  labels: ["Cotisation à jour", "Cotisation non à jour"],

  responsive: [
    {
      breakpoint: 480,
      options: {
        chart: {
          width: 480,
        },
        legend: {
          position: "top",
        },
      },
    },
  ],
};

export const CotisationScoutUnite: FC<Props> = ({ uniteId }) => {
  const [annee, setAnnee] = useState(new Date().getFullYear());

  const { data, isLoading, isError } = useQuery({
    queryKey: ["cotisation_scout_unite", uniteId, annee],
    queryFn: async () => {
      return await statApi.unites.cotisation(uniteId, { annee });
    },
  });

  if (isLoading) {
    return <LoaderSpinner className="mt-4 text-center" />;
  }

  if (isError || !data) {
    return <p className="text-danger mt-4 text-center">Impossible de charger les cotisations.</p>;
  }

  const byCode = Object.fromEntries(data.map((d) => [d.code, parseInt(String(d.total), 10) || 0]));
  const series = [byCode.a_jour ?? 0, byCode.non_a_jour ?? 0];

  return (
    <>
      <div className="d-flex justify-content-between align-items-center mt-3 mb-2">
        <AnneeFilter value={annee} onChange={setAnnee} />
        <ExportButton
          onClick={() =>
            downloadCsv(
              `cotisations-unite-${annee}`,
              [
                { key: "nom", label: "Etat" },
                { key: "total", label: "Nombre" },
              ],
              data
            )
          }
        />
      </div>

      <Row className="g-3 mt-2">
        {data?.map((item) => (
          <Col key={item.code} xs={6}>
            <Card className="mb-0">
              <Card.Body>
                <h5 className="text-uppercase">{item.nom}</h5>
                <div className="mt-2 fs-2">{item.total}</div>
              </Card.Body>
            </Card>
          </Col>
        ))}
      </Row>

      {Boolean(series.length) && series.some((v) => v > 0) ? (
        <div className="mt-4 d-flex d-sm-block justify-content-center">
          <Chart options={options} series={series} type="pie" height={400} />
        </div>
      ) : (
        <p className="text-muted mt-4 text-center">Aucune cotisation pour {annee}.</p>
      )}
    </>
  );
};
