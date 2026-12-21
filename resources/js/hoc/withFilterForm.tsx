import { FC } from "react";
import { Button, Col, Form, Offcanvas, Row } from "react-bootstrap";
import { FormProvider, useForm } from "react-hook-form";

type HocCompomentProps = {
  applyFiler: (data?: any) => void;
  onReset?: () => Record<string, any>;
  defaultValues?: Record<string, any>;
  show?: boolean;
  close: () => void;
};

export type FilterWrapperProps = {};

export function withFilterForm(Wrapper: FC<FilterWrapperProps>) {
  const HocCompoment: FC<HocCompomentProps> = ({ applyFiler, onReset, defaultValues, show, close }) => {
    const methods = useForm({ defaultValues });

    const onSubmit = (data: any) => {
      applyFiler(data);
    };

    return (
      <Offcanvas show={show} onHide={close} placement="end" style={{ maxWidth: "100vw" }}>
        <Offcanvas.Header closeButton>
          <Offcanvas.Title className="text-dark">Recherche avancée</Offcanvas.Title>
        </Offcanvas.Header>

        <Offcanvas.Body className="bg-gray-100">
          <FormProvider {...methods}>
            <Form onSubmit={methods.handleSubmit(onSubmit)}>
              <Row className="g-3">
                <Wrapper />
                <Col xs={12}>
                  <div className="d-flex flex-column flex-sm-row justify-content-sm-end gap-2">
                    <Button
                      onClick={() => {
                        if (onReset) {
                          methods.reset({}, { keepDefaultValues: false, keepValues: false });
                          Object.keys(defaultValues || {}).forEach((key) => {
                            methods.resetField(key);
                          });
                        }
                        applyFiler();
                      }}
                      variant="outline-danger"
                      style={{ minHeight: "44px" }}
                    >
                      Ré-initialiser
                    </Button>
                    <Button onClick={methods.handleSubmit(onSubmit)} style={{ minHeight: "44px" }}>
                      Appliquer
                    </Button>
                  </div>
                </Col>
              </Row>
            </Form>
          </FormProvider>
        </Offcanvas.Body>
      </Offcanvas>
    );
  };

  return HocCompoment;
}
