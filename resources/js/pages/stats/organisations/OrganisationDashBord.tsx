import { useQuery } from "@tanstack/react-query";
import { statApi } from "api";
import { FC, useMemo } from "react";
import { Card, Table, Row, Col, ProgressBar } from "react-bootstrap";
import { Link } from "react-router-dom";
import { StatOrgaNature } from "types/stats.type";
import { LINKS } from "utils";
import { NATURE } from "utils/constants";
import { ExportButton } from "../common";
import { downloadCsv } from "utils/csv";

type ItemProps = {
  title: string;
  rows: Array<{
    region: string;
    nombre: number;
    id: string;
  }>;
  nature: string;
  filename: string;
};
const Item: FC<ItemProps> = ({ title, rows, nature, filename }) => {
  const total = useMemo(() => {
    return rows.map((e) => e.nombre).reduce((c, p) => p + c, 0);
  }, [rows]);
  return (
    <>
      <Card body>
        <ExportButton
          className="float-end"
          onClick={() =>
            downloadCsv(
              filename,
              [
                { key: "region", label: "Région" },
                { key: "nombre", label: nature === "groupe" ? "Nombre de groupe" : "Nombre d'unité" },
              ],
              rows
            )
          }
        />
        <h4 className="fs-5 fw-regular mt-1 mb-3">{title}</h4>

        <Table responsive className="table table-sm table-striped table-centered mb-0 font-14">
          <thead className="table-light">
            <tr>
              <th>Région</th>
              <th className="text-center">Nombre {nature === "groupe" ? "de groupe" : "d'unité"}</th>
              <th style={{ width: "100px" }}>&nbsp;</th>
            </tr>
          </thead>
          <tbody>
            {rows.length === 0 && (
              <tr>
                <td colSpan={3} className="text-muted text-center">
                  Aucune donnée
                </td>
              </tr>
            )}
            {rows.map((row) => (
              <tr key={row.id}>
                <td>
                  <Link to={LINKS.organisations.view(row.id)} className="text-black">
                    {row.region}
                  </Link>
                </td>
                <td className="text-primary text-center fw-bold">{row.nombre}</td>
                <td>
                  <ProgressBar
                    variant="info"
                    now={total > 0 ? (row.nombre / total) * 100 : 0}
                    style={{ height: "6px" }}
                  />
                </td>
              </tr>
            ))}
          </tbody>
        </Table>
      </Card>
    </>
  );
};

const OrganisationDashBord = () => {
  const byRegionQuery = useQuery({
    queryKey: ["dash_organisation_regions"],
    networkMode: "offlineFirst",
    queryFn: async () => {
      const { data } = await statApi.organisations.byRegion();
      return data;
    },
  });

  const coutAllQuery = useQuery({
    queryKey: ["dash_organisation"],
    networkMode: "offlineFirst",
    queryFn: async () => {
      const { data } = await statApi.organisations.countAll();
      return data;
    },
  });

  if (byRegionQuery.isError || coutAllQuery.isError) {
    return <p className="text-danger">Impossible de charger les statistiques organisations.</p>;
  }

  if (byRegionQuery.isLoading || coutAllQuery.isLoading || !byRegionQuery.data || !coutAllQuery.data) {
    return <p className="text-muted">Chargement des organisations...</p>;
  }

  const convert = (a: StatOrgaNature) => {
    if (a.code === "unite") {
      return 3;
    }
    if (a.code === "groupe") {
      return 2;
    }
    return 1;
  };

  return (
    <>
      <Row className="g-3">
        {coutAllQuery.data
          .filter((e) => [NATURE.groupe, NATURE.region, NATURE.unite].includes(e.code))
          .sort((a, b) => {
            return convert(b) - convert(a);
          })
          .map((item) => (
            <Col xs={6} sm={4} key={item.code}>
              <Card className="mb-0">
                <Card.Body>
                  <h5 className="text-uppercase">{item.code}</h5>
                  <div className="mt-2 fs-2 mb-0 text-primary">{item.nombre}</div>
                </Card.Body>
              </Card>
            </Col>
          ))}
      </Row>
      <Row className="g-3 mt-2">
        <Col xs={12} sm={6}>
          <Item
            title="Nombre d'unités par région"
            filename="unites-par-region"
            rows={byRegionQuery.data.map((item: any) => ({
              id: item.id,
              region: item.nom,
              nombre: parseInt(item.nombre_unite),
            }))}
            nature={NATURE.unite}
          />
        </Col>
        <Col xs={12} sm={6}>
          <Item
            title="Nombre de groupes par région"
            filename="groupes-par-region"
            rows={byRegionQuery.data.map((item: any) => ({
              id: item.id,
              region: item.nom,
              nombre: parseInt(item.nombre_groupe),
            }))}
            nature={NATURE.groupe}
          />
        </Col>
      </Row>
    </>
  );
};

export default OrganisationDashBord;
