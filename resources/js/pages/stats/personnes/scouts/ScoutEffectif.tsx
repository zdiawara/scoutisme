import { useQuery } from "@tanstack/react-query";
import { statApi } from "api";
import { DashBoardWrapper, ExportButton } from "../../common";
import { Alert, Card, Col, Container, Row } from "react-bootstrap";
import { EffectifScoutList } from "./EffectifScoutList";
import { useMemo } from "react";
import { downloadCsv } from "utils/csv";

export const ScoutEffectifByRegion = () => {
  const generalQuery = useQuery({
    queryKey: ["dash_effectifs_generaux"],
    queryFn: () => statApi.personnes.effectifGeneral(),
  });

  const query = useQuery({
    queryKey: ["dash_scouts_regions"],
    networkMode: "offlineFirst",
    queryFn: async () => {
      const result = await statApi.personnes.byRegion();
      return result;
    },
  });

  const cumul = useMemo(() => {
    return (
      query.data?.headers
        .filter((e) => !["cumul", "nom"].includes(e.code))
        .map((header) => {
          return {
            label: header.nom,
            code: header.code,
            value: query.data.data.map((e) => e[header.code] || 0).reduce((a, b) => a + b, 0),
          };
        }) || []
    );
  }, [query.data]);

  if (query.isError || generalQuery.isError) {
    return <Alert variant="danger">Impossible de charger les statistiques des effectifs.</Alert>;
  }

  if (query.isLoading || generalQuery.isLoading) {
    return <span>Chargement ...</span>;
  }

  if (!query.data?.data || !generalQuery.data) {
    return <Alert variant="danger">Les statistiques des effectifs sont indisponibles.</Alert>;
  }

  const exportCsv = () => {
    const headers = query.data.headers;
    downloadCsv(
      "effectifs-scouts-par-region",
      headers.map((h) => ({
        key: h.code,
        label: h.nom,
        getValue: (row) => row[h.code],
      })),
      query.data.data
    );
  };

  return (
    <Container>
      <Row className="g-3 mb-3">
        <Col xs={6} sm={3}>
          <Card className="mb-0">
            <Card.Body>
              <h5 className="text-uppercase">Ressources Adultes</h5>
              <div className="mt-2 fs-2">{generalQuery.data.adultes}</div>
            </Card.Body>
          </Card>
        </Col>
        <Col xs={6} sm={3}>
          <Card className="mb-0">
            <Card.Body>
              <h5 className="text-uppercase">Effectif total</h5>
              <div className="mt-2 fs-2">{generalQuery.data.total}</div>
            </Card.Body>
          </Card>
        </Col>
        {cumul.map((item) => (
          <Col xs={6} sm={3} key={item.code}>
            <Card className="mb-0">
              <Card.Body>
                <h5 className="text-uppercase">{item.label}</h5>
                <div className="mt-2 fs-2">{item.value}</div>
              </Card.Body>
            </Card>
          </Col>
        ))}
      </Row>
      <DashBoardWrapper defaultActiveKey="liste">
        <ExportButton className="float-end" onClick={exportCsv} />
        <h4 className="fs-5 fw-regular mt-1 mb-3">Effectif des scouts par région</h4>
        <EffectifScoutList headers={query.data?.headers} data={query.data?.data} />
      </DashBoardWrapper>
    </Container>
  );
};
